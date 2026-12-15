<?php

namespace App\Libraries\Excel;

/**
 * Pure planning for historical sales imports: item resolution, auto-create
 * plans, source_ref dedupe and optional cumulative stock simulation.
 * No DB access.
 */
class SalesImportPlanner
{
    /**
     * @param list<array{row:int,data:array}> $validRows
     * @param array<string, list<array>> $productsByNormName  norm => rows (id,name,status,stock_qty)
     * @param array<string, list<array>> $servicesByNormName  norm => rows (id,name,status)
     * @param list<string> $existingSourceRefs refs already present for this business
     * @param array{missing_item_action:string,duplicate_action:string,deduct_stock:bool} $options
     */
    public static function plan(array $validRows, array $productsByNormName, array $servicesByNormName, array $existingSourceRefs, array $options): array
    {
        $catalogs = [
            'product' => $productsByNormName,
            'service' => $servicesByNormName,
        ];
        $virtualStock = [];
        foreach ($productsByNormName as $rows) {
            foreach ($rows as $row) {
                $virtualStock[(string) $row['id']] = (int) ($row['stock_qty'] ?? 0);
            }
        }

        $seenRefs = array_fill_keys($existingSourceRefs, true);
        $actions = [];
        $errors = [];
        $summary = [
            'sales_imported' => 0,
            'items_created' => 0,
            'skipped_rows' => 0,
            'stock_deducted_units' => 0,
            'inactive_item_rows' => 0,
        ];

        foreach ($validRows as $i => $entry) {
            $data = $entry['data'];
            $rowNum = $entry['row'];
            $ref = $data['source_ref'] ?? null;

            if (str_starts_with(CatalogImportPlanner::normalizeName((string) $data['name']), 'example')) {
                $errors[] = ['row' => $rowNum, 'field' => 'item_name', 'message' => 'This looks like the template EXAMPLE row. Delete it from your file before importing.', 'value' => mb_substr((string) $data['name'], 0, 80)];
                $actions[] = ['row' => $rowNum, 'action' => 'error', 'data' => $data];
                continue;
            }

            if ($ref !== null && $ref !== '') {
                if (isset($seenRefs[$ref])) {
                    if ($options['duplicate_action'] === 'error') {
                        $errors[] = ['row' => $rowNum, 'field' => 'source_ref', 'message' => 'Duplicate source_ref "' . $ref . '" (already imported).', 'value' => mb_substr($ref, 0, 80)];
                        $actions[] = ['row' => $rowNum, 'action' => 'error', 'data' => $data];
                    } else {
                        $summary['skipped_rows']++;
                        $actions[] = ['row' => $rowNum, 'action' => 'skip', 'data' => $data];
                    }
                    continue;
                }
                $seenRefs[$ref] = true;
            }

            $type = $data['item_type'];
            $norm = CatalogImportPlanner::normalizeName((string) $data['name']);
            $matches = $catalogs[$type][$norm] ?? [];

            if (count($matches) > 1) {
                $errors[] = ['row' => $rowNum, 'field' => 'item_name', 'message' => 'Ambiguous: ' . count($matches) . ' ' . $type . 's named "' . $data['name'] . '".', 'value' => mb_substr((string) $data['name'], 0, 80)];
                $actions[] = ['row' => $rowNum, 'action' => 'error', 'data' => $data];
                continue;
            }

            $itemRef = null;
            if (count($matches) === 1) {
                $match = $matches[0];
                $itemRef = ['item_type' => $type, 'item_id' => $match['id'] ?? null, 'temp' => $match['temp'] ?? null];
                if (($match['status'] ?? 'active') === 'inactive') {
                    $summary['inactive_item_rows']++;
                }
            } elseif ($options['missing_item_action'] === 'create') {
                $temp = 'new:' . $i;
                $createData = $type === 'product'
                    ? ['name' => trim((string) $data['name']), 'category' => 'General', 'price' => (float) $data['unit_price'], 'stock_qty' => 0, 'status' => 'active']
                    : ['name' => trim((string) $data['name']), 'charged_per' => 'Page', 'price' => (float) $data['unit_price'], 'description' => '', 'status' => 'active'];
                $catalogs[$type][$norm][] = ['id' => null, 'temp' => $temp, 'name' => $data['name'], 'status' => 'active', 'stock_qty' => 0];
                $virtualStock[$temp] = 0;
                $summary['items_created']++;
                $itemRef = ['item_type' => $type, 'item_id' => null, 'temp' => $temp, 'create_data' => $createData];
            } else {
                $errors[] = ['row' => $rowNum, 'field' => 'item_name', 'message' => 'Unknown ' . $type . ' "' . $data['name'] . '" (not in catalog).', 'value' => mb_substr((string) $data['name'], 0, 80)];
                $actions[] = ['row' => $rowNum, 'action' => 'error', 'data' => $data];
                continue;
            }

            if (! empty($options['deduct_stock']) && $type === 'product') {
                $stockKey = $itemRef['temp'] ?? (string) ($itemRef['item_id'] ?? '');
                $available = (int) ($virtualStock[$stockKey] ?? 0);
                if ($available < (int) $data['quantity']) {
                    $errors[] = ['row' => $rowNum, 'field' => 'quantity', 'message' => 'Insufficient stock for "' . $data['name'] . '" (available ' . $available . ').', 'value' => (string) $data['quantity']];
                    $actions[] = ['row' => $rowNum, 'action' => 'error', 'data' => $data];
                    continue;
                }
                $virtualStock[$stockKey] = $available - (int) $data['quantity'];
                $summary['stock_deducted_units'] += (int) $data['quantity'];
            }

            $summary['sales_imported']++;
            $actions[] = ['row' => $rowNum, 'action' => 'insert', 'item' => $itemRef, 'data' => $data];
        }

        return ['actions' => $actions, 'errors' => $errors, 'summary' => $summary];
    }
}
