<?php

namespace App\Libraries\Excel;

/**
 * Maps spreadsheet header labels to canonical import fields.
 * Pure functions only — unit-testable without PhpSpreadsheet or a DB.
 */
class HeaderMapper
{
    /** @return array<string, list<string>> canonical field => header aliases (normalized) */
    public static function aliases(): array
    {
        return [
            'name'        => ['name', 'item_name', 'item', 'product', 'service', 'product_name', 'service_name'],
            'price'       => ['price', 'unit_price', 'amount', 'rate'],
            'category'    => ['category'],
            'stock_qty'   => ['stock_qty', 'stock', 'qty', 'quantity', 'quantity_on_hand', 'on_hand'],
            'status'      => ['status', 'active'],
            'charged_per' => ['charged_per', 'unit', 'per'],
            'description' => ['description', 'desc', 'details', 'note', 'notes'],
            'item_type'   => ['item_type', 'type', 'kind'],
            'sold_at'     => ['sold_at', 'date', 'datetime', 'sale_date', 'transaction_date'],
            'quantity'    => ['quantity', 'qty', 'units'],
            'unit_price'  => ['unit_price', 'price', 'unitprice'],
            'total'       => ['total', 'amount', 'line_total', 'sales'],
            'source_ref'  => ['source_ref', 'external_ref', 'ref', 'reference', 'receipt_no', 'receipt_number', 'invoice_no'],
        ];
    }

    /** @return list<string> required canonical fields per import kind */
    public static function requiredFields(string $kind): array
    {
        return match ($kind) {
            'products' => ['name', 'price'],
            'services' => ['name', 'price'],
            'sales'    => ['name', 'item_type', 'sold_at', 'quantity', 'unit_price'],
            default    => [],
        };
    }

    /** @return list<string> all canonical fields accepted per kind (others are ignored) */
    public static function fieldsFor(string $kind): array
    {
        return match ($kind) {
            'products' => ['name', 'price', 'category', 'stock_qty', 'status'],
            'services' => ['name', 'price', 'charged_per', 'description', 'status'],
            'sales'    => ['name', 'item_type', 'sold_at', 'quantity', 'unit_price', 'total', 'source_ref'],
            default    => [],
        };
    }

    public static function normalize(mixed $value): string
    {
        $text = is_scalar($value) ? (string) $value : '';
        if (str_starts_with($text, "\xEF\xBB\xBF")) {
            $text = substr($text, 3);
        }
        $text = mb_strtolower(trim($text));
        $text = (string) preg_replace('/[^a-z0-9]+/', '_', $text);

        return trim($text, '_');
    }

    /**
     * Score a candidate header row: how many required fields it provides.
     *
     * @param list<mixed> $cells raw cell values of the row
     */
    public static function scoreRow(array $cells, string $kind): int
    {
        $fields = self::fieldsFor($kind);
        $found = [];
        foreach ($cells as $cell) {
            $field = self::fieldForHeader(self::normalize($cell), $fields);
            if ($field !== null) {
                $found[$field] = true;
            }
        }
        $score = 0;
        foreach (self::requiredFields($kind) as $required) {
            if (isset($found[$required])) {
                $score++;
            }
        }

        return $score;
    }

    /**
     * Build field => column-index map from a header row.
     *
     * @param list<mixed> $cells
     * @return array{map: array<string,int>, ignored: list<string>, error: ?string}
     */
    public static function map(array $cells, string $kind): array
    {
        $fields = self::fieldsFor($kind);
        $map = [];
        $ignored = [];
        $error = null;

        foreach ($cells as $index => $cell) {
            $normalized = self::normalize($cell);
            if ($normalized === '') {
                continue;
            }
            $field = self::fieldForHeader($normalized, $fields);
            if ($field === null) {
                $ignored[] = trim((string) $cell);
                continue;
            }
            if (isset($map[$field])) {
                $error = 'Duplicate column for "' . $field . '" ("' . trim((string) $cell) . '"). Remove or rename one of them.';
                continue;
            }
            $map[$field] = $index;
        }

        if ($error === null) {
            $missing = [];
            foreach (self::requiredFields($kind) as $required) {
                if (! isset($map[$required])) {
                    $missing[] = self::displayName($kind, $required);
                }
            }
            if ($missing !== []) {
                $error = 'Missing required column(s): ' . implode(', ', $missing) . '. Check the template headers.';
            }
        }

        return ['map' => $map, 'ignored' => $ignored, 'error' => $error];
    }

    private static function fieldForHeader(string $normalized, array $fields): ?string
    {
        if ($normalized === '') {
            return null;
        }
        $aliases = self::aliases();
        foreach ($fields as $field) {
            if ($normalized === $field || in_array($normalized, $aliases[$field] ?? [], true)) {
                return $field;
            }
        }

        return null;
    }

    private static function displayName(string $kind, string $field): string
    {
        return match ($kind . ':' . $field) {
            'sales:name' => 'item_name',
            default      => $field,
        };
    }
}
