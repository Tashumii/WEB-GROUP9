<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Adds Excel-import dedupe/batch columns to sales (nullable; legacy rows unaffected). */
class AddSalesSourceRef extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('source_ref', 'sales')) {
            $this->forge->addColumn('sales', [
                'source_ref' => [
                    'type' => 'VARCHAR',
                    'constraint' => 191,
                    'null' => true,
                    'after' => 'sold_at',
                ],
                'import_batch_id' => [
                    'type' => 'CHAR',
                    'constraint' => 36,
                    'null' => true,
                    'after' => 'source_ref',
                ],
            ]);
        }

        if (! $this->hasIndex('uk_sales_biz_source_ref')) {
            $this->db->query('ALTER TABLE sales ADD UNIQUE KEY uk_sales_biz_source_ref (business_id, source_ref)');
        }
        if (! $this->hasIndex('idx_sales_import_batch')) {
            $this->db->query('ALTER TABLE sales ADD KEY idx_sales_import_batch (import_batch_id)');
        }
    }

    public function down()
    {
        if ($this->hasIndex('idx_sales_import_batch')) {
            $this->db->query('ALTER TABLE sales DROP INDEX idx_sales_import_batch');
        }
        if ($this->hasIndex('uk_sales_biz_source_ref')) {
            $this->db->query('ALTER TABLE sales DROP INDEX uk_sales_biz_source_ref');
        }
        if ($this->db->fieldExists('import_batch_id', 'sales')) {
            $this->forge->dropColumn('sales', 'import_batch_id');
        }
        if ($this->db->fieldExists('source_ref', 'sales')) {
            $this->forge->dropColumn('sales', 'source_ref');
        }
    }

    private function hasIndex(string $name): bool
    {
        $rows = $this->db->query('SHOW INDEX FROM sales WHERE Key_name = ?', [$name])->getResultArray();

        return $rows !== [];
    }
}
