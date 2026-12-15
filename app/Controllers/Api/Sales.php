<?php

namespace App\Controllers\Api;

use App\Exceptions\ApiException;
use App\Libraries\SalesService;
use App\Models\SaleModel;

class Sales extends ApiController
{
    public function index()
    {
        $method = $this->method();
        if ($method === 'POST') {
            return $this->dispatch(function (array $body, ?int $userId, ?int $businessId) {
                return $this->json((new SalesService($this->db))->record((int) $businessId, $userId, $body), 201);
            });
        }
        if ($method !== 'GET') {
            return $this->jsonError('Method not allowed.', 405);
        }

        return $this->dispatch(function (array $body, ?int $userId, ?int $businessId) {
            $this->auth->requireRole((int) $businessId, ['owner', 'admin']);
            ['range' => $range, 'dateFrom' => $dateFrom, 'dateTo' => $dateTo, 'type' => $type, 'search' => $search] = $this->parseHistoryFilters();

            $rows = (new SaleModel())->listHistory((int) $businessId, $range, $dateFrom, $dateTo, $type, $search);

            $formatted = [];
            $total = 0.0;
            $productTotal = 0.0;
            $serviceTotal = 0.0;
            $totalUnits = 0;
            foreach ($rows as $row) {
                $amount = (float) $row['total'];
                $total += $amount;
                $totalUnits += (int) $row['quantity'];
                if ($row['item_type'] === 'product') {
                    $productTotal += $amount;
                } else {
                    $serviceTotal += $amount;
                }
                $timestamp = strtotime((string) $row['sold_at']);
                $formatted[] = [
                    'id' => (int) $row['id'],
                    'date' => date('M j', $timestamp),
                    'raw_date' => date('Y-m-d', $timestamp),
                    'time' => date('g:iA', $timestamp),
                    'item_name' => $row['item_name'],
                    'type' => ucfirst($row['item_type']),
                    'quantity' => (int) $row['quantity'],
                    'unit_price' => (float) $row['unit_price'],
                    'total' => $amount,
                ];
            }
            $productPct = $total > 0 ? (int) round(($productTotal / $total) * 100) : 0;
            $servicePct = $total > 0 ? 100 - $productPct : 0;
            return $this->json([
                'success' => true,
                'summary' => [
                    'total_amount' => $total,
                    'record_count' => count($formatted),
                    'total_units' => $totalUnits,
                    'avg_order_value' => count($formatted) > 0 ? round($total / count($formatted), 2) : 0,
                    'product_revenue' => $productTotal,
                    'service_revenue' => $serviceTotal,
                    'product_percentage' => $productPct,
                    'service_percentage' => $servicePct,
                    'percentage_label' => "{$productPct}% / {$servicePct}%",
                ],
                'sales' => $formatted,
            ]);
        });
    }

    /** @return array{range:string,dateFrom:string,dateTo:string,type:string,search:string} */
    private function parseHistoryFilters(): array
    {
        $range = trim((string) ($this->request->getGet('range') ?? 'all'));
        $dateFrom = trim((string) ($this->request->getGet('date_from') ?? $this->request->getGet('from') ?? ''));
        $dateTo = trim((string) ($this->request->getGet('date_to') ?? $this->request->getGet('to') ?? ''));
        $type = strtolower(trim((string) ($this->request->getGet('type') ?? 'all')));
        $search = trim((string) ($this->request->getGet('search') ?? $this->request->getGet('q') ?? ''));

        if (($dateFrom !== '' && ! $this->isValidDate($dateFrom)) || ($dateTo !== '' && ! $this->isValidDate($dateTo))) {
            throw new ApiException('Invalid date format', 400);
        }
        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            throw new ApiException('date_from cannot be after date_to', 400);
        }

        return ['range' => $range, 'dateFrom' => $dateFrom, 'dateTo' => $dateTo, 'type' => $type, 'search' => $search];
    }

    public function importExcel()
    {
        return $this->dispatchUpload(function ($userId, $businessId, $file, array $fields) {
            $this->auth->requireRole((int) $businessId, ['owner', 'admin']);
            $read = $this->readImportFile($file, 'sales', 10000);

            $now = new \DateTimeImmutable('now', new \DateTimeZone('Asia/Manila'));
            $valid = [];
            $errors = [];
            foreach ($read['rows'] as $entry) {
                $result = \App\Libraries\Excel\RowValidators::validateSaleRow($entry['data'], $now);
                foreach ($result['errors'] as $error) {
                    $errors[] = ['row' => $entry['row']] + $error;
                }
                if ($result['data'] !== null) {
                    $valid[] = ['row' => $entry['row'], 'data' => $result['data']];
                }
            }

            $mode = (($fields['mode'] ?? 'preview') === 'import') ? 'import' : 'preview';
            $options = [
                'missing_item_action' => in_array($fields['missing_item_action'] ?? '', ['reject', 'create'], true) ? $fields['missing_item_action'] : 'create',
                'duplicate_action'    => in_array($fields['duplicate_action'] ?? '', ['skip', 'error'], true) ? $fields['duplicate_action'] : 'skip',
                'deduct_stock'        => filter_var($fields['deduct_stock'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
            $atomic = filter_var($fields['atomic'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $result = (new \App\Libraries\Excel\SalesImporter($this->db))->import(
                (int) $businessId,
                $userId === null ? null : (int) $userId,
                $valid,
                $options,
                $mode === 'preview',
                $atomic
            );

            $allErrors = array_merge($errors, $result['errors']);
            $failedRows = (count($read['rows']) - count($valid)) + count($result['errors']);
            $summary = $result['summary'] + [
                'total_rows' => count($read['rows']),
                'valid_rows' => count($valid),
                'failed_rows' => $failedRows,
                'errors_truncated' => count($allErrors) > 100,
                'ignored_columns' => $read['ignored'],
            ];
            log_message('info', '[ExcelImport] business={business} user={user} kind=sales mode={mode} imported={imported} created_items={created} skipped={skipped} failed={failed}', [
                'business' => $businessId,
                'user' => $userId,
                'mode' => $mode,
                'imported' => $summary['sales_imported'],
                'created' => $summary['items_created'],
                'skipped' => $summary['skipped_rows'],
                'failed' => $failedRows,
            ]);

            $payload = [
                'mode' => $mode,
                'preview' => $mode === 'preview',
                'summary' => $summary,
                'errors' => array_slice($allErrors, 0, 100),
                'detected_columns' => $read['detected'],
                'preview_items' => $this->previewItemsFromActions($result['actions'] ?? [], 'sales'),
            ];
            if ($result['aborted']) {
                $payload['success'] = false;
                $payload['error'] = 'Import aborted: ' . $failedRows . ' row(s) failed. No changes were saved.';

                return $this->json($payload, 422);
            }
            $payload['success'] = true;

            return $this->json($payload);
        });
    }

    public function exportExcel()
    {
        return $this->dispatchDownload(function ($userId, $businessId) {
            $this->auth->requireRole((int) $businessId, ['owner', 'admin']);
            ['range' => $range, 'dateFrom' => $dateFrom, 'dateTo' => $dateTo, 'type' => $type, 'search' => $search] = $this->parseHistoryFilters();

            $rows = (new SaleModel())->listHistory((int) $businessId, $range, $dateFrom, $dateTo, $type, $search);
            if (count($rows) > 20000) {
                throw new ApiException('Too many rows to export (max 20,000). Narrow the date range or filters first.', 422);
            }
            $rows = array_reverse($rows); // ascending sold_at for spreadsheet reading

            $headers = ['sold_at', 'item_name', 'item_type', 'quantity', 'unit_price', 'total', 'recorded_by', 'source_ref'];
            $totalQty = 0;
            $totalAmount = 0.0;
            $mapped = [];
            foreach ($rows as $row) {
                $totalQty += (int) $row['quantity'];
                $totalAmount += (float) $row['total'];
                $mapped[] = [
                    'sold_at'     => new \DateTimeImmutable((string) $row['sold_at']),
                    'item_name'   => $row['item_name'],
                    'item_type'   => $row['item_type'],
                    'quantity'    => (int) $row['quantity'],
                    'unit_price'  => (float) $row['unit_price'],
                    'total'       => (float) $row['total'],
                    'recorded_by' => $row['recorded_by_name'] ?? '',
                    'source_ref'  => $row['source_ref'] ?? '',
                ];
            }

            $from = $dateFrom !== '' ? $dateFrom : 'all';
            $to = $dateTo !== '' ? $dateTo : 'all';
            $path = \App\Libraries\Excel\ExcelWriter::write(
                'Sales history',
                $headers,
                $mapped,
                ['item_name' => 'TOTAL', 'quantity' => $totalQty, 'total' => round($totalAmount, 2)]
            );

            return $this->downloadTempFile($path, 'sales-history-' . $from . '_' . $to . '.xlsx');
        });
    }

    public function templateExcel()
    {
        return $this->dispatchDownload(function ($userId, $businessId) {
            $this->auth->requireRole((int) $businessId, ['owner', 'admin']);
            $headers = ['item_name', 'item_type', 'sold_at', 'quantity', 'unit_price', 'total', 'source_ref'];
            $example = [
                'item_name'  => 'EXAMPLE Ballpen',
                'item_type'  => 'product',
                'sold_at'    => '2026-01-15 09:30:00',
                'quantity'   => 2,
                'unit_price' => 25,
                'total'      => 50,
                'source_ref' => 'EXAMPLE-001',
            ];
            $instructions = [
                'Historical sales import template. Row 1 is the header row - keep it.',
                'Required: item_name, item_type (product/service), sold_at (YYYY-MM-DD HH:mm), quantity, unit_price.',
                'Optional: total (blank = computed), source_ref (your old receipt/invoice number - re-importing the same file skips rows already imported).',
                'Delete the EXAMPLE row before importing, or preview will show it.',
                'Missing items are auto-created at their first unit_price. Historical sales do NOT deduct stock unless you tick Deduct stock in the import dialog.',
                'Column order does not matter and common header aliases (Qty, Date, Price) are accepted - Preview shows how your file was read.',
            ];
            $path = \App\Libraries\Excel\ExcelWriter::template('sales', $headers, $example, $instructions);

            return $this->downloadTempFile($path, 'template-sales.xlsx');
        });
    }
}
