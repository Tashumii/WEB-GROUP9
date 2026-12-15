<?php

namespace App\Libraries\Excel;

use DateTimeInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Writes .xlsx files (exports + templates) to a temp path for download.
 * All values are static — no formulas are ever generated.
 */
class ExcelWriter
{
    /**
     * @param list<string> $headers canonical column names, in output order
     * @param list<array<string,mixed>> $rows assoc field => value
     * @return string absolute temp file path (.xlsx); caller unlinks after sending
     */
    public static function write(string $sheetTitle, array $headers, array $rows, ?array $totalsRow = null): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($sheetTitle, 0, 31));

        self::writeHeader($sheet, $headers);
        $r = 2;
        foreach ($rows as $row) {
            foreach ($headers as $c => $header) {
                self::writeCell($sheet, $c + 1, $r, $header, $row[$header] ?? null);
            }
            $r++;
        }
        if ($totalsRow !== null) {
            foreach ($headers as $c => $header) {
                if (array_key_exists($header, $totalsRow)) {
                    self::writeCell($sheet, $c + 1, $r, $header, $totalsRow[$header]);
                }
            }
            $sheet->getStyle('A' . $r . ':' . $sheet->getHighestColumn() . $r)
                ->getFont()->setBold(true);
        }

        self::finishSheet($sheet, $headers);

        return self::save($spreadsheet);
    }

    /** Template workbook: example row on the data sheet + Instructions sheet. */
    public static function template(string $kind, array $headers, array $exampleRow, array $instructionLines): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr(ucfirst($kind), 0, 31));
        self::writeHeader($sheet, $headers);
        foreach ($headers as $c => $header) {
            self::writeCell($sheet, $c + 1, 2, $header, $exampleRow[$header] ?? null);
        }
        self::finishSheet($sheet, $headers);

        $instructions = $spreadsheet->createSheet();
        $instructions->setTitle('Instructions');
        $row = 1;
        foreach ($instructionLines as $line) {
            $instructions->setCellValueExplicit('A' . $row, self::escape((string) $line), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $row++;
        }
        $instructions->getColumnDimension('A')->setWidth(110);

        return self::save($spreadsheet);
    }

    private static function writeHeader(Worksheet $sheet, array $headers): void
    {
        foreach ($headers as $c => $header) {
            $cell = $sheet->getCell(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c + 1) . '1');
            $cell->setValueExplicit($header, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $cell->getStyle()->getFont()->setBold(true);
            $cell->getStyle()->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('E8E8E8');
        }
    }

    private static function writeCell(Worksheet $sheet, int $col, int $row, string $field, mixed $value): void
    {
        $cell = $sheet->getCell(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col) . $row);
        if ($value === null || $value === '') {
            $cell->setValueExplicit(null, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NULL);

            return;
        }
        if ($value instanceof DateTimeInterface) {
            $cell->setValueExplicit(\PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel($value), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
            $cell->getStyle()->getNumberFormat()->setFormatCode('yyyy-mm-dd hh:mm');

            return;
        }
        if (is_int($value) || is_float($value)) {
            $cell->setValueExplicit($value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
            if (in_array($field, ['price', 'unit_price', 'total'], true)) {
                $cell->getStyle()->getNumberFormat()->setFormatCode('#,##0.00');
            }

            return;
        }
        $cell->getStyle()->getAlignment()->setWrapText(false);
        $cell->setValueExplicit(self::escape((string) $value), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    }

    private static function finishSheet(Worksheet $sheet, array $headers): void
    {
        $sheet->freezePane('A2');
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $sheet->setAutoFilter('A1:' . $lastCol . '1');
        foreach ($headers as $c => $header) {
            $width = match ($header) {
                'name', 'item_name' => 28,
                'description' => 40,
                'sold_at', 'created_at' => 18,
                'source_ref', 'recorded_by' => 20,
                default => 14,
            };
            $column = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c + 1);
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
    }

    /** Neutralize spreadsheet formula injection in string cells. */
    public static function escape(string $value): string
    {
        if ($value !== '' && preg_match('/^\s*[=+\-@|]/', $value)) {
            return "'" . $value;
        }
        if (str_starts_with($value, "\t") || str_starts_with($value, "\r")) {
            return "'" . $value;
        }

        return $value;
    }

    private static function save(Spreadsheet $spreadsheet): string
    {
        $path = tempnam(sys_get_temp_dir(), 'excel_') . '.xlsx';
        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save($path);

        return $path;
    }
}
