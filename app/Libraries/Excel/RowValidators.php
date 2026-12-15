<?php

namespace App\Libraries\Excel;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * Pure per-row validation for Excel imports. Rules mirror the JSON paths
 * (CatalogController::validatedItem, SalesService) and the schema limits,
 * but import is stricter: oversized values are errors, never truncated.
 */
class RowValidators
{
    /**
     * @param array<string,mixed> $raw canonical field => raw cell value
     * @return array{data: ?array, errors: list<array{field:string,message:string,value:string}>}
     */
    public static function validateProductRow(array $raw): array
    {
        $errors = [];
        $name = self::text($raw['name'] ?? null, 'name', 255, $errors, true);
        $price = self::money($raw['price'] ?? null, 'price', $errors);
        $category = self::text($raw['category'] ?? null, 'category', 100, $errors, false);
        $stock = self::integer($raw['stock_qty'] ?? null, 'stock_qty', $errors, 0, true, 0, null);
        $status = self::status($raw['status'] ?? null, 'status', $errors);

        if ($errors !== []) {
            return ['data' => null, 'errors' => $errors];
        }

        return [
            'data' => [
                'name'      => $name,
                'category'  => ($category === '' ? 'General' : $category),
                'price'     => $price,
                'stock_qty' => $stock,
                'status'    => $status,
            ],
            'errors' => [],
        ];
    }

    /**
     * @param array<string,mixed> $raw
     * @return array{data: ?array, errors: list<array{field:string,message:string,value:string}>}
     */
    public static function validateServiceRow(array $raw): array
    {
        $errors = [];
        $name = self::text($raw['name'] ?? null, 'name', 255, $errors, true);
        $price = self::money($raw['price'] ?? null, 'price', $errors);
        $chargedPer = self::text($raw['charged_per'] ?? null, 'charged_per', 50, $errors, false);
        $description = self::rawText($raw['description'] ?? null);
        if (mb_strlen($description) > 10000) {
            $errors[] = self::error('description', 'Description is too long (max 10,000 characters).', $description);
        }
        $status = self::status($raw['status'] ?? null, 'status', $errors);

        if ($errors !== []) {
            return ['data' => null, 'errors' => $errors];
        }

        return [
            'data' => [
                'name'        => $name,
                'charged_per' => ($chargedPer === '' ? 'Page' : $chargedPer),
                'price'       => $price,
                'description' => $description,
                'status'      => $status,
            ],
            'errors' => [],
        ];
    }

    /**
     * @param array<string,mixed> $raw
     * @return array{data: ?array, errors: list<array{field:string,message:string,value:string}>}
     */
    public static function validateSaleRow(array $raw, DateTimeImmutable $now): array
    {
        $errors = [];
        $name = self::text($raw['name'] ?? null, 'item_name', 255, $errors, true);
        $type = self::itemType($raw['item_type'] ?? null, $errors);
        $soldAt = self::soldAt($raw['sold_at'] ?? null, $now, $errors);
        $quantity = self::integer($raw['quantity'] ?? null, 'quantity', $errors, 1, false, 1, 100000);
        $unitPrice = self::money($raw['unit_price'] ?? null, 'unit_price', $errors);
        $sourceRef = self::text($raw['source_ref'] ?? null, 'source_ref', 191, $errors, false);

        $total = null;
        $totalRaw = $raw['total'] ?? null;
        if ($totalRaw !== null && trim((string) $totalRaw) !== '') {
            $total = self::money($totalRaw, 'total', $errors);
        }

        if ($quantity !== null && $unitPrice !== null) {
            $computed = round($quantity * $unitPrice, 2);
            if ($total !== null && abs($total - $computed) > 0.01) {
                $errors[] = self::error('total', sprintf('Total %s does not match quantity × unit price (%s).', number_format($total, 2), number_format($computed, 2)), (string) $totalRaw);
            }
            $total = $computed;
        }

        if ($errors !== []) {
            return ['data' => null, 'errors' => $errors];
        }

        return [
            'data' => [
                'name'       => $name,
                'item_type'  => $type,
                'sold_at'    => $soldAt,
                'quantity'   => $quantity,
                'unit_price' => $unitPrice,
                'total'      => $total,
                'source_ref' => ($sourceRef === '' ? null : $sourceRef),
            ],
            'errors' => [],
        ];
    }

    private static function error(string $field, string $message, mixed $value): array
    {
        $text = is_scalar($value) ? (string) $value : gettype($value);

        return ['field' => $field, 'message' => $message, 'value' => mb_substr($text, 0, 80)];
    }

    private static function text(mixed $value, string $field, int $max, array &$errors, bool $required): string
    {
        $text = is_scalar($value) ? trim((string) $value) : '';
        if ($required && $text === '') {
            $errors[] = self::error($field, ucfirst($field) . ' is required.', $value);
        } elseif (mb_strlen($text) > $max) {
            $errors[] = self::error($field, ucfirst($field) . ' is too long (max ' . $max . ' characters).', $value);
        }

        return $text;
    }

    private static function rawText(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private static function money(mixed $value, string $field, array &$errors): ?float
    {
        if (is_int($value) || is_float($value)) {
            $amount = (float) $value;
        } elseif (is_string($value) && trim($value) !== '') {
            $clean = str_replace(['₱', '$', ','], '', trim($value));
            $amount = filter_var($clean, FILTER_VALIDATE_FLOAT);
            if ($amount === false) {
                $errors[] = self::error($field, ucfirst($field) . ' must be a number.', $value);

                return null;
            }
        } else {
            $errors[] = self::error($field, ucfirst($field) . ' is required.', $value);

            return null;
        }
        if ($amount < 0) {
            $errors[] = self::error($field, ucfirst($field) . ' must be 0 or greater.', $value);

            return null;
        }
        if ($amount > 99999999.99) {
            $errors[] = self::error($field, ucfirst($field) . ' is too large.', $value);

            return null;
        }

        return round($amount, 2);
    }

    private static function integer(mixed $value, string $field, array &$errors, int $default, bool $allowEmpty, ?int $min, ?int $max): ?int
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            if ($allowEmpty) {
                return $default;
            }
            $errors[] = self::error($field, ucfirst($field) . ' is required.', $value);

            return null;
        }
        $number = filter_var($value, FILTER_VALIDATE_FLOAT);
        if ($number === false || floor((float) $number) !== (float) $number) {
            $errors[] = self::error($field, ucfirst($field) . ' must be a whole number.', $value);

            return null;
        }
        $int = (int) $number;
        if (($min !== null && $int < $min) || ($max !== null && $int > $max)) {
            $range = ($min !== null && $max !== null) ? $min . '–' . $max : '0 or greater';
            $errors[] = self::error($field, ucfirst($field) . ' must be ' . ($min === 0 ? '0 or greater' : $range) . '.', $value);

            return null;
        }

        return $int;
    }

    private static function status(mixed $value, string $field, array &$errors): string
    {
        $text = is_scalar($value) ? mb_strtolower(trim((string) $value)) : '';
        if ($text === '' || in_array($text, ['active', 'available', '1', 'yes'], true)) {
            return 'active';
        }
        if (in_array($text, ['inactive', 'unavailable', '0', 'no'], true)) {
            return 'inactive';
        }
        $errors[] = self::error($field, 'Status must be active/available or inactive/unavailable.', $value);

        return 'active';
    }

    private static function itemType(mixed $value, array &$errors): ?string
    {
        $text = is_scalar($value) ? mb_strtolower(trim((string) $value)) : '';
        if ($text === 'product' || $text === 'products') {
            return 'product';
        }
        if ($text === 'service' || $text === 'services') {
            return 'service';
        }
        $errors[] = self::error('item_type', 'Item type is required and must be product or service.', $value);

        return null;
    }

    private static function soldAt(mixed $value, DateTimeImmutable $now, array &$errors): ?string
    {
        $date = null;
        if ($value instanceof DateTimeInterface) {
            $date = DateTimeImmutable::createFromInterface($value);
        } elseif (is_int($value) || is_float($value)) {
            // Excel serial date (1900 system; PhpSpreadsheet handles the leap-year offset).
            $date = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $value);
        } elseif (is_string($value) && trim($value) !== '') {
            $date = self::parseDateString(trim($value));
        }

        if ($date === null) {
            $errors[] = self::error('sold_at', 'Date/time is required (use YYYY-MM-DD HH:mm).', $value);

            return null;
        }
        $date = $date->setTimezone(new \DateTimeZone('Asia/Manila'));
        if ($date > $now) {
            $errors[] = self::error('sold_at', 'Date/time cannot be in the future.', $value);

            return null;
        }
        if ($date < new DateTimeImmutable('1970-01-01 00:00:00', new \DateTimeZone('Asia/Manila'))) {
            $errors[] = self::error('sold_at', 'Date/time is before 1970.', $value);

            return null;
        }

        return $date->format('Y-m-d H:i:s');
    }

    private static function parseDateString(string $text): ?DateTimeImmutable
    {
        $tz = new \DateTimeZone('Asia/Manila');
        foreach (['Y-m-d H:i:s', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d'] as $format) {
            $parsed = DateTimeImmutable::createFromFormat($format, $text, $tz);
            if ($parsed !== false && $parsed->format($format) === $text) {
                return $parsed;
            }
        }
        // Slash dates: accept only when unambiguous — first component > 12 means d/m/Y,
        // second > 12 means m/d/Y. Both ≤ 12 is ambiguous: reject rather than guess.
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})(?:[ ](\d{1,2}):(\d{2})(?::(\d{2}))?)?$#', $text, $m)) {
            [$first, $second, $year] = [(int) $m[1], (int) $m[2], (int) $m[3]];
            if ($first <= 12 && $second <= 12) {
                return null;
            }
            [$day, $month] = $first > 12 ? [$first, $second] : [$second, $first];
            $time = sprintf('%02d:%02d:%02d', (int) ($m[4] ?? 0), (int) ($m[5] ?? 0), (int) ($m[6] ?? 0));
            $candidate = sprintf('%04d-%02d-%02d %s', $year, $month, $day, $time);
            $parsed = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $candidate, $tz);
            if ($parsed === false || $parsed->format('Y-m-d') !== substr($candidate, 0, 10)) {
                return null;
            }

            return $parsed;
        }

        return null;
    }
}
