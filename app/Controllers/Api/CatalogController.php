<?php

namespace App\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\ProductModel;
use App\Models\ServiceModel;
use App\Models\SaleModel;

abstract class CatalogController extends ApiController
{
    /** @return array{table:string,type:string,label:string} */
    abstract protected function catalog(): array;

    public function index()
    {
        $method = $this->method();
        if (! in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
            return $this->jsonError('Method not allowed.', 405);
        }

        return $this->dispatch(function (array $body, ?int $userId, ?int $businessId) use ($method) {
            $catalog = $this->catalog();
            if ($method === 'GET') {
                return $this->listItems($catalog, (int) $businessId);
            }

            $action = $method === 'POST' ? (string) ($body['action'] ?? 'create') : strtolower($method);
            if (($method !== 'POST' && $method !== 'GET') || $action !== 'create') {
                $this->requireAdmin((int) $businessId);
            }

            if ($action === 'create') {
                return $this->createItem($catalog, (int) $businessId, $body);
            }
            if ($action === 'update') {
                $id = $this->inputInt($body, 'id') ?: (int) $this->request->getGet('id');
                return $this->updateItem($catalog, (int) $businessId, $id, $body);
            }
            if ($action === 'delete') {
                $id = $this->inputInt($body, 'id') ?: (int) $this->request->getGet('id');
                return $this->deleteItem($catalog, (int) $businessId, $id);
            }
            throw new ApiException('Unknown action.', 400);
        });
    }

    /** @return array{0: list<string>, 1: list<mixed>} WHERE fragments + bound params for catalog list/export */
    private function catalogWhere(array $catalog, int $businessId): array
    {
        $type = $catalog['type'];
        $search = trim((string) ($this->request->getGet('search') ?? $this->request->getGet('q') ?? ''));
        $status = trim((string) ($this->request->getGet('status') ?? 'all'));
        $where = ['business_id = ?'];
        $params = [$businessId];

        if ($search !== '') {
            $field = $type === 'product' ? '(name LIKE ? OR category LIKE ?)' : '(name LIKE ? OR description LIKE ?)';
            $escaped = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $where[] = $field;
            $params[] = $escaped;
            $params[] = $escaped;
        }
        if ($type === 'product' && trim((string) $this->request->getGet('category')) !== '') {
            $where[] = 'category = ?';
            $params[] = trim((string) $this->request->getGet('category'));
        }
        if ($type === 'product') {
            if ($status === 'available') {
                $where[] = "status = 'active' AND stock_qty > 10";
            } elseif ($status === 'low') {
                $where[] = "status = 'active' AND stock_qty <= 10";
            } elseif (in_array($status, ['unavailable', 'inactive'], true)) {
                $where[] = "status = 'inactive'";
            }
        } elseif (in_array($status, ['available', 'active'], true)) {
            $where[] = "status = 'active'";
        } elseif (in_array($status, ['unavailable', 'inactive'], true)) {
            $where[] = "status = 'inactive'";
        }

        return [$where, $params];
    }

    private function listItems(array $catalog, int $businessId)
    {
        $type = $catalog['type'];
        [$where, $params] = $this->catalogWhere($catalog, $businessId);

        $model = $type === 'product' ? new ProductModel() : new ServiceModel();
        $rows = $model->db->query('SELECT * FROM ' . $model->table . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC', $params)->getResultArray();
        if ($type === 'product') {
            $formatted = array_map(static function (array $row): array {
                $stock = (int) $row['stock_qty'];
                $inactive = $row['status'] === 'inactive';
                return [
                    'id' => (int) $row['id'],
                    'business_id' => (int) $row['business_id'],
                    'name' => $row['name'],
                    'category' => $row['category'] ?? 'General',
                    'price' => (float) $row['price'],
                    'stock' => $stock,
                    'status' => $row['status'],
                    'badge' => ($inactive || $stock <= 10) ? 'status-low' : 'status-available',
                    'status_label' => $inactive ? 'Unavailable' : ($stock <= 10 ? 'Low stock' : 'Available'),
                ];
            }, $rows);
            $counts = $model->countsForBusiness($businessId);
            $top = $model->topForBusiness($businessId);
            $revenue = ['revenue' => $model->revenueForBusiness($businessId)];
            return $this->json([
                'success' => true,
                'products' => $formatted,
                'counts' => [
                    'total' => (int) ($counts['total'] ?? 0),
                    'available' => (int) ($counts['available'] ?? 0),
                    'low_stock' => (int) ($counts['low_stock'] ?? 0),
                    'unavailable' => (int) ($counts['unavailable'] ?? 0),
                ],
                'revenue' => (float) ($revenue['revenue'] ?? 0),
                'top_product' => $top ? ['name' => $top['name'], 'revenue' => (float) $top['total_revenue']] : null,
            ]);
        }

        $formatted = array_map(static function (array $row): array {
            $isActive = $row['status'] === 'active';
            return [
                'id' => (int) $row['id'],
                'business_id' => (int) $row['business_id'],
                'name' => $row['name'],
                'charged_per' => $row['charged_per'] ?? 'Page',
                'price' => (float) $row['price'],
                'description' => $row['description'] ?? '',
                'status' => $row['status'],
                'badge' => $isActive ? 'status-available' : 'status-low',
                'status_label' => $isActive ? 'Available' : 'Unavailable',
            ];
        }, $rows);
        $counts = $model->countsForBusiness($businessId);
        $top = $model->topForBusiness($businessId);
        $revenue = ['revenue' => $model->revenueForBusiness($businessId)];
        return $this->json([
            'success' => true,
            'services' => $formatted,
            'counts' => [
                'total' => (int) ($counts['total'] ?? 0),
                'available' => (int) ($counts['available'] ?? 0),
                'unavailable' => (int) ($counts['unavailable'] ?? 0),
            ],
            'revenue' => (float) ($revenue['revenue'] ?? 0),
            'top_service' => $top ? ['name' => $top['name'], 'revenue' => (float) $top['total_revenue']] : null,
        ]);
    }

    private function createItem(array $catalog, int $businessId, array $body)
    {
        $data = $this->validatedItem($catalog, $body);
        $data['business_id'] = $businessId;
        $model = $catalog['type'] === 'product' ? new ProductModel() : new ServiceModel();
        $model->insert($data);
        $id = (int) $model->getInsertID();
        $idKey = $catalog['type'] === 'product' ? 'product_id' : 'service_id';
        return $this->json(['success' => true, 'message' => ucfirst($catalog['type']) . ' created', $idKey => $id], 201);
    }

    private function updateItem(array $catalog, int $businessId, int $id, array $body)
    {
        if ($id <= 0) {
            throw new ApiException(ucfirst($catalog['type']) . ' ID required', 400);
        }
        $model = $catalog['type'] === 'product' ? new ProductModel() : new ServiceModel();
        $exists = $model->where(['id' => $id, 'business_id' => $businessId])->first();
        if (! $exists) {
            throw new ApiException(ucfirst($catalog['type']) . ' not found', 404);
        }
        $model->builder()->where(['id' => $id, 'business_id' => $businessId])->set($this->validatedItem($catalog, $body))->update();
        return $this->json(['success' => true, 'message' => ucfirst($catalog['type']) . ' updated']);
    }

    private function deleteItem(array $catalog, int $businessId, int $id)
    {
        if ($id <= 0) {
            throw new ApiException(ucfirst($catalog['type']) . ' ID required', 400);
        }
        $model = $catalog['type'] === 'product' ? new ProductModel() : new ServiceModel();
        $exists = $model->where(['id' => $id, 'business_id' => $businessId])->first();
        if (! $exists) {
            throw new ApiException(ucfirst($catalog['type']) . ' not found', 404);
        }
        $saleModel = new SaleModel();
        $salesCount = $saleModel->where([
            'business_id' => $businessId,
            'item_type' => $catalog['type'],
            'item_id' => $id,
        ])->countAllResults();
        if ($salesCount > 0) {
            throw new ApiException('Cannot delete a ' . $catalog['type'] . ' with sales history. Set it to inactive instead.', 409);
        }
        $model->builder()->where(['id' => $id, 'business_id' => $businessId])->delete();
        return $this->json(['success' => true, 'message' => ucfirst($catalog['type']) . ' deleted']);
    }

    public function importExcel()
    {
        $catalog = $this->catalog();
        $kind = $catalog['type'] === 'product' ? 'products' : 'services';

        return $this->dispatchUpload(function ($userId, $businessId, $file, array $fields) use ($catalog, $kind) {
            $this->requireAdmin((int) $businessId);
            $read = $this->readImportFile($file, $kind, 5000);

            $valid = [];
            $errors = [];
            foreach ($read['rows'] as $entry) {
                $result = $kind === 'products'
                    ? \App\Libraries\Excel\RowValidators::validateProductRow($entry['data'])
                    : \App\Libraries\Excel\RowValidators::validateServiceRow($entry['data']);
                foreach ($result['errors'] as $error) {
                    $errors[] = ['row' => $entry['row']] + $error;
                }
                if ($result['data'] !== null) {
                    $valid[] = ['row' => $entry['row'], 'data' => $result['data']];
                }
            }

            $mode = (($fields['mode'] ?? 'preview') === 'import') ? 'import' : 'preview';
            $duplicateAction = in_array($fields['duplicate_action'] ?? '', ['skip', 'update', 'create'], true) ? $fields['duplicate_action'] : 'update';
            $atomic = filter_var($fields['atomic'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $result = (new \App\Libraries\Excel\CatalogImporter($this->db))->import(
                $catalog['type'],
                (int) $businessId,
                $valid,
                $duplicateAction,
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
            log_message('info', '[ExcelImport] business={business} user={user} kind={kind} mode={mode} created={created} updated={updated} skipped={skipped} failed={failed}', [
                'business' => $businessId,
                'user' => $userId,
                'kind' => $kind,
                'mode' => $mode,
                'created' => $summary['created_rows'],
                'updated' => $summary['updated_rows'],
                'skipped' => $summary['skipped_rows'],
                'failed' => $failedRows,
            ]);

            $payload = [
                'mode' => $mode,
                'preview' => $mode === 'preview',
                'summary' => $summary,
                'errors' => array_slice($allErrors, 0, 100),
                'detected_columns' => $read['detected'],
                'preview_items' => $this->previewItemsFromActions($result['actions'] ?? [], $kind),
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
        $catalog = $this->catalog();
        $kind = $catalog['type'] === 'product' ? 'products' : 'services';

        return $this->dispatchDownload(function ($userId, $businessId) use ($catalog, $kind) {
            $this->requireAdmin((int) $businessId);
            [$where, $params] = $this->catalogWhere($catalog, (int) $businessId);
            $model = $catalog['type'] === 'product' ? new ProductModel() : new ServiceModel();
            $rows = $model->db->query(
                'SELECT * FROM ' . $model->table . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY name ASC, id ASC LIMIT 20001',
                $params
            )->getResultArray();
            if (count($rows) > 20000) {
                throw new ApiException('Too many rows to export (max 20,000). Narrow the filters first.', 422);
            }

            if ($catalog['type'] === 'product') {
                $headers = ['id', 'name', 'category', 'price', 'stock_qty', 'status', 'created_at'];
                $mapped = array_map(static fn (array $row): array => [
                    'id' => (int) $row['id'],
                    'name' => $row['name'],
                    'category' => $row['category'] ?? 'General',
                    'price' => (float) $row['price'],
                    'stock_qty' => (int) $row['stock_qty'],
                    'status' => $row['status'],
                    'created_at' => new \DateTimeImmutable((string) $row['created_at']),
                ], $rows);
            } else {
                $headers = ['id', 'name', 'charged_per', 'price', 'description', 'status', 'created_at'];
                $mapped = array_map(static fn (array $row): array => [
                    'id' => (int) $row['id'],
                    'name' => $row['name'],
                    'charged_per' => $row['charged_per'] ?? 'Page',
                    'price' => (float) $row['price'],
                    'description' => $row['description'] ?? '',
                    'status' => $row['status'],
                    'created_at' => new \DateTimeImmutable((string) $row['created_at']),
                ], $rows);
            }

            $path = \App\Libraries\Excel\ExcelWriter::write(ucfirst($kind), $headers, $mapped);

            return $this->downloadTempFile($path, $kind . '-' . date('Ymd-His') . '.xlsx');
        });
    }

    public function templateExcel()
    {
        $catalog = $this->catalog();
        $kind = $catalog['type'] === 'product' ? 'products' : 'services';

        return $this->dispatchDownload(function ($userId, $businessId) use ($catalog, $kind) {
            if ($catalog['type'] === 'product') {
                $headers = ['name', 'category', 'price', 'stock_qty', 'status'];
                $example = ['name' => 'EXAMPLE Ballpen', 'category' => 'Writing', 'price' => 25, 'stock_qty' => 100, 'status' => 'active'];
                $instructions = [
                    'Products import template. Row 1 is the header row - keep it.',
                    'Required: name, price. Optional: category (default General), stock_qty (default 0), status (active/inactive).',
                    'Delete the EXAMPLE row before importing, or preview will show it as a new product named EXAMPLE Ballpen.',
                    'Duplicate names: the import dialog lets you skip, update, or create duplicates. Default is update.',
                    'Prices may include the peso sign or commas. Dates are not used in this file.',
                ];
            } else {
                $headers = ['name', 'charged_per', 'price', 'description', 'status'];
                $example = ['name' => 'EXAMPLE Photocopy', 'charged_per' => 'Page', 'price' => 5, 'description' => 'Example service - delete this row', 'status' => 'active'];
                $instructions = [
                    'Services import template. Row 1 is the header row - keep it.',
                    'Required: name, price. Optional: charged_per (default Page), description, status (active/inactive).',
                    'Delete the EXAMPLE row before importing, or preview will show it as a new service named EXAMPLE Photocopy.',
                    'Duplicate names: the import dialog lets you skip, update, or create duplicates. Default is update.',
                ];
            }
            $path = \App\Libraries\Excel\ExcelWriter::template($kind, $headers, $example, $instructions);

            return $this->downloadTempFile($path, 'template-' . $kind . '.xlsx');
        });
    }

    private function validatedItem(array $catalog, array $body): array
    {
        $name = $this->inputString($body, 'name', 256);
        $priceRaw = $body['price'] ?? null;
        $price = filter_var($priceRaw, FILTER_VALIDATE_FLOAT);
        $status = in_array($body['status'] ?? '', ['active', 'inactive'], true) ? $body['status'] : 'active';
        if ($name === '' || $price === false || $price < 0) {
            throw new ApiException($catalog['type'] === 'product' ? 'Valid product name, price and stock are required' : 'Valid service name and price are required', 400);
        }
        if (strlen($name) > 255) {
            throw new ApiException(ucfirst($catalog['type']) . ' name is too long', 400);
        }

        if ($catalog['type'] === 'product') {
            $category = $this->inputString($body, 'category', 101);
            $stock = filter_var($body['stock'] ?? $body['stock_qty'] ?? 0, FILTER_VALIDATE_INT);
            if ($stock === false || $stock < 0) {
                throw new ApiException('Valid product name, price and stock are required', 400);
            }
            if (strlen($category) > 100) {
                throw new ApiException('Category is too long', 400);
            }
            return [
                'name' => $name,
                'category' => $category === '' ? 'General' : $category,
                'price' => $price,
                'stock_qty' => (int) $stock,
                'status' => $status,
            ];
        }

        $chargedPer = $this->inputString($body, 'charged_per', 51);
        if (strlen($chargedPer) > 50) {
            throw new ApiException('Charged per value is too long', 400);
        }
        return [
            'name' => $name,
            'charged_per' => $chargedPer === '' ? 'Page' : $chargedPer,
            'price' => $price,
            'description' => $this->inputString($body, 'description', 10000),
            'status' => $status,
        ];
    }
}
