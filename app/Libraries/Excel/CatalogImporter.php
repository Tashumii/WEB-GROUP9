<?php

namespace App\Libraries\Excel;

use App\Models\ProductModel;
use App\Models\ServiceModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;

/**
 * Executes a catalog import plan in one transaction.
 * Preview mode runs the identical planner and writes nothing.
 */
class CatalogImporter
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * @param string $type 'product'|'service'
     * @param list<array{row:int,data:array}> $validRows
     * @return array{summary: array, errors: list<array>, aborted: bool}
     */
    public function import(string $type, int $businessId, array $validRows, string $duplicateAction, bool $preview, bool $atomic): array
    {
        $model = $type === 'product' ? new ProductModel($this->db) : new ServiceModel($this->db);
        $existing = $model->where('business_id', $businessId)->findAll();
        $byName = [];
        foreach ($existing as $row) {
            $byName[CatalogImportPlanner::normalizeName((string) $row['name'])][] = [
                'id' => (int) $row['id'],
                'name' => (string) $row['name'],
            ];
        }

        $plan = CatalogImportPlanner::plan($validRows, $byName, $duplicateAction);
        $aborted = $atomic && $plan['errors'] !== [];

        if (! $preview && ! $aborted) {
            $this->db->transBegin();
            try {
                $tempIds = [];
                foreach ($plan['actions'] as $action) {
                    if ($action['action'] === 'create') {
                        $data = $action['data'];
                        $data['business_id'] = $businessId;
                        $model->insert($data);
                        $tempIds[$action['temp']] = (int) $model->getInsertID();
                    } elseif ($action['action'] === 'update') {
                        $targetId = $action['target_id'];
                        if ($targetId === null && isset($action['target_temp'])) {
                            $targetId = $tempIds[$action['target_temp']] ?? null;
                        }
                        if ($targetId !== null) {
                            $model->builder()->where(['id' => $targetId, 'business_id' => $businessId])->set($action['data'])->update();
                        }
                    }
                }
                if ($this->db->transStatus() === false) {
                    $this->db->transRollback();
                    throw new \RuntimeException('Catalog import failed.');
                }
                $this->db->transCommit();
            } catch (\Throwable $e) {
                $this->db->transRollback();
                throw $e;
            }
        }

        $summary = $plan['summary'];
        if ($aborted) {
            $summary = ['created_rows' => 0, 'updated_rows' => 0, 'skipped_rows' => $plan['summary']['skipped_rows']];
        }

        return ['summary' => $summary, 'errors' => $plan['errors'], 'aborted' => $aborted, 'actions' => $plan['actions']];
    }
}
