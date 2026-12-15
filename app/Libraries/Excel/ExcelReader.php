<?php

namespace App\Libraries\Excel;

use App\Exceptions\ApiException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use ZipArchive;

/**
 * Reads the first sheet of an uploaded .xlsx file.
 * Guards run before PhpSpreadsheet loads anything (zip-bomb / macro / traversal).
 */
class ExcelReader
{
    private const MAX_ENTRIES = 100;
    private const MAX_UNCOMPRESSED_BYTES = 52428800; // 50 MB

    /**
     * @return array{rows: list<array{row:int,data:array<string,mixed>}>, ignored: list<string>,
     *               detected: array<string,string>, header_row: int}
     */
    public static function read(string $path, string $kind): array
    {
        $type = self::detectType($path);
        if ($type === 'xlsx') {
            self::guardZip($path);
        }

        try {
            if ($type === 'csv') {
                $reader = IOFactory::createReader('Csv');
                $reader->setDelimiter(self::detectDelimiter($path));
                $reader->setInputEncoding(self::detectEncoding($path));
            } else {
                $reader = IOFactory::createReader($type === 'xls' ? 'Xls' : 'Xlsx');
            }
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($path);
        } catch (ApiException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new ApiException('Could not read this file. Save it as .xlsx, .xls or .csv and try again.', 400);
        }

        $sheet = $spreadsheet->getSheet(0);
        $highestRow = min((int) $sheet->getHighestRow(), 200000);
        $highestCol = $sheet->getHighestColumn();
        $highestColIndex = $highestCol === '' ? 0 : \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestCol);

        // Header detection: best-scoring row within the first 5 rows.
        $bestRow = 0;
        $bestScore = 0;
        $bestCells = [];
        for ($r = 1; $r <= min(5, $highestRow); $r++) {
            $cells = [];
            for ($c = 1; $c <= $highestColIndex; $c++) {
                $cells[] = $sheet->getCell(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c) . $r)->getValue();
            }
            $score = HeaderMapper::scoreRow($cells, $kind);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestRow = $r;
                $bestCells = $cells;
            }
        }

        if ($bestRow === 0 || $bestScore === 0) {
            throw new ApiException('Could not find a header row. Expected columns: ' . implode(', ', array_map(
                static fn (string $f): string => $f === 'name' && $kind === 'sales' ? 'item_name' : $f,
                HeaderMapper::requiredFields($kind)
            )) . '.', 400);
        }

        $mapped = HeaderMapper::map($bestCells, $kind);
        if ($mapped['error'] !== null) {
            throw new ApiException($mapped['error'], 400);
        }

        $detected = [];
        foreach ($mapped['map'] as $field => $index) {
            $detected[$field] = trim((string) ($bestCells[$index] ?? ''));
        }

        $rows = [];
        for ($r = $bestRow + 1; $r <= $highestRow; $r++) {
            $data = [];
            $blank = true;
            foreach ($mapped['map'] as $field => $index) {
                $value = $sheet->getCell(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1) . $r)->getValue();
                $data[$field] = $value;
                if ($value !== null && !(is_string($value) && trim($value) === '')) {
                    $blank = false;
                }
            }
            if ($blank) {
                continue;
            }
            // Skip the TOTAL footer row written by the sales exporter so
            // exported files round-trip through import without a bogus row.
            if ($kind === 'sales'
                && strtoupper(trim((string) ($data['name'] ?? ''))) === 'TOTAL'
                && trim((string) ($data['item_type'] ?? '')) === ''
                && trim((string) ($data['sold_at'] ?? '')) === '') {
                continue;
            }
            $rows[] = ['row' => $r, 'data' => $data];
        }

        return [
            'rows' => $rows,
            'ignored' => $mapped['ignored'],
            'detected' => $detected,
            'header_row' => $bestRow,
        ];
    }

    /** Sniffs the real format from magic bytes — never trusts the client filename. */
    private static function detectType(string $path): string
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            throw new ApiException('Uploaded file could not be read.', 400);
        }
        $head = fread($handle, 8192);
        fclose($handle);
        $head = is_string($head) ? $head : '';

        if (str_starts_with($head, 'PK')) {
            return 'xlsx';
        }
        if (str_starts_with($head, "\xD0\xCF\x11\xE0")) {
            return 'xls';
        }
        if (str_contains($head, "\0")) {
            throw new ApiException('This file is not a valid Excel workbook or CSV. Save it as .xlsx, .xls or .csv and try again.', 400);
        }

        return 'csv';
    }

    private static function detectDelimiter(string $path): string
    {
        $sample = self::sample($path);
        foreach (explode("\n", $sample) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $counts = [',' => substr_count($line, ','), ';' => substr_count($line, ';'), "\t" => substr_count($line, "\t")];
            $best = array_search(max($counts), $counts, true);

            return $best === false ? ',' : $best;
        }

        return ',';
    }

    private static function detectEncoding(string $path): string
    {
        // Windows Excel CSV exports are often ANSI (CP1252); invalid UTF-8 => convert from CP1252.
        return mb_check_encoding(self::sample($path), 'UTF-8') ? 'UTF-8' : 'Windows-1252';
    }

    private static function sample(string $path): string
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return '';
        }
        $data = fread($handle, 65536);
        fclose($handle);

        return is_string($data) ? $data : '';
    }

    private static function guardZip(string $path): void
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            throw new ApiException('Uploaded file could not be read.', 400);
        }
        $signature = fread($handle, 2);
        fclose($handle);
        if ($signature !== 'PK') {
            throw new ApiException('This file is not a valid .xlsx workbook. Save it as .xlsx and try again.', 400);
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new ApiException('Could not read this Excel file. Save it as .xlsx and try again.', 400);
        }
        $totalSize = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $name = (string) ($stat['name'] ?? '');
            if ($i >= self::MAX_ENTRIES
                || str_contains($name, '..')
                || str_starts_with($name, '/')
                || str_contains($name, 'vbaProject.bin')) {
                $zip->close();
                throw new ApiException('This workbook is not accepted (too large, macro-enabled, or unsafe contents). Save a plain .xlsx copy and try again.', 400);
            }
            $totalSize += (int) ($stat['size'] ?? 0);
            if ($totalSize > self::MAX_UNCOMPRESSED_BYTES) {
                $zip->close();
                throw new ApiException('This workbook is too large when unpacked. Use a smaller .xlsx file.', 400);
            }
        }
        $zip->close();
    }
}
