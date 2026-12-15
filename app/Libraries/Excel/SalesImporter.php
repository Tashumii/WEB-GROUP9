<?php

namespace App\Libraries\Excel;

use App\Models\ProductModel;
use App\Models\SaleModel;
use App\Models\ServiceModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;

/**
 * Executes a historical sales import plan in one transaction.
 * Deliberately does NOT reuse SalesService::record() (which forces
 * current price/time and active+in-stock items).
 */
class SalesImporter
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * @param list<array{row:int,data:array}> $validRows
     * @param array{missing_item_action:string,duplicate_action:string,deduct_stock:bool} $options
     * @return array{summary: array, errors: list<array>, aborted: bool}
     */
    public function import(int $businessId, ?int $userId, array $validRows, array $options, bool $preview, bool $atomic): array
    {
        $productModel = new ProductModel($this->db);
        $serviceModel = new ServiceModel($this->db);
        $saleModel = new SaleModel($this->db);

        $productsByName = [];
        foreach ($productModel->where('business_id', $businessId)->findAll() as $row) {
            $productsByName[CatalogImportPlanner::normalizeName((string) $row['name'])][] = $row;
        }
        $servicesByName = [];
        foreach ($serviceModel->where('business_id', $businessId)->findAll() as $row) {
            $servicesByName[CatalogImportPlanner::normalizeName((string) $row['name'])][] = $row;
        }
        $existingRefs = array_column(
            $saleModel->where('business_id', $businessId)->where('source_ref IS NOT NULL', null, false)->findAll(),
            'source_ref'
        );

        $plan = SalesImportPlanner::plan($validRows, $productsByName, $servicesByName, $existingRefs, $options);
        $aborted = $atomic && $plan['errors'] !== [];

        if (! $preview && ! $aborted) {
            $batchId = self::uuidV4();
            $this->db->transBegin();
            try {
                $tempIds = [];
                $deducted = 0;
                foreach ($plan['actions'] as $action) {
                    if ($action['action'] !== 'insert') {
                        continue;
                    }
                    $item = $action['item'];
                    $data = $action['data'];
                    $type = $item['item_type'];

                    if (isset($item['create_data'])) {
                        $create = $item['create_data'];
                        $create['business_id'] = $businessId;
                        if ($type === 'product') {
                            $productModel->insert($create);
                            $itemId = (int) $productModel->getInsertID();
                        } else {
                            $serviceModel->insert($create);
                            $itemId = (int) $serviceModel->getInsertID();
                        }
                        $tempIds[$item['temp']] = $itemId;
                    } elseif ($item['temp'] !== null && $item['temp'] !== '') {
                        $itemId = $tempIds[$item['temp']] ?? null;
                    } else {
                        $itemId = (int) $item['item_id'];
                    }
                    if ($itemId === null) {
                        throw new \RuntimeException('Imported item could not be resolved.');
                    }

                    if (! empty($options['deduct_stock']) && $type === 'product') {
                        $productModel->builder()
                            ->where(['id' => $itemId, 'business_id' => $businessId])
                            ->where('stock_qty >=', (int) $data['quantity'], false)
                            ->set('stock_qty', 'stock_qty - ' . (int) $data['quantity'], false)
                            ->update();
                        if ($this->db->affectedRows() !== 1) {
                            throw new \RuntimeException('Insufficient stock during sales import.');
                        }
                        $deducted += (int) $data['quantity'];
                    }

                    try {
                        $saleModel->insert([
                            'business_id'    => $businessId,
                            'recorded_by'    => $userId,
                            'item_type'      => $type,
                            'item_id'        => $itemId,
                            'quantity'       => (int) $data['quantity'],
                            'unit_price'     => (float) $data['unit_price'],
                            'total'          => (float) $data['total'],
                            'sold_at'        => $data['sold_at'],
                            'source_ref'     => $data['source_ref'],
                            'import_batch_id' => $batchId,
                        ]);
                    } catch (\Throwable $e) {
                        // Concurrent duplicate source_ref: count as skipped, keep batch.
                        if (str_contains($e->getMessage(), 'Duplicate entry')) {
                            $plan['summary']['skipped_rows']++;
                            $plan['summary']['sales_imported'] = max(0, $plan['summary']['sales_imported'] - 1);
                            continue;
                        }
                        throw $e;
                    }
                }
                if ($this->db->transStatus() === false) {
                    $this->db->transRollback();
                    throw new \RuntimeException('Sales import failed.');
                }
                $this->db->transCommit();
                $plan['summary']['stock_deducted_units'] = $deducted;
            } catch (\Throwable $e) {
                $this->db->transRollback();
                throw $e;
            }
        }

        $summary = $plan['summary'];
        if ($aborted) {
            $summary['sales_imported'] = 0;
            $summary['items_created'] = 0;
            $summary['stock_deducted_units'] = 0;
        }

        return ['summary' => $summary, 'errors' => $plan['errors'], 'aborted' => $aborted, 'actions' => $plan['actions']];
    }

    private static function uuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);
        $hex = bin2hex($bytes);

        return sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20, 12));
    }
}
