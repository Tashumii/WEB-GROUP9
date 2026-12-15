<?php

namespace Tests\Integration;

use App\Libraries\Excel\CatalogImporter;
use App\Libraries\Excel\SalesImporter;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * Service-level integration tests for the Excel importers against the
 * SQLite in-memory "tests" group with a hand-built schema mirroring
 * the MySQL production tables (existing migrations are MySQL-only).
 */
class ExcelImportTest extends CIUnitTestCase
{
    protected $db;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db = Database::connect();
        // The "tests" group uses a `db_` table prefix — create prefixed tables
        // so model/builder queries (which apply the prefix) find them.
        foreach (['sales', 'products', 'services'] as $table) {
            $this->db->query("DROP TABLE IF EXISTS db_{$table}");
        }
        $this->db->query("CREATE TABLE db_products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            name VARCHAR(255) NOT NULL,
            category VARCHAR(100) NOT NULL DEFAULT 'General',
            price REAL NOT NULL,
            stock_qty INTEGER NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP)");
        $this->db->query("CREATE TABLE db_services (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            name VARCHAR(255) NOT NULL,
            charged_per VARCHAR(50) NOT NULL DEFAULT 'Page',
            price REAL NOT NULL,
            description TEXT,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP)");
        $this->db->query("CREATE TABLE db_sales (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            recorded_by INTEGER NULL,
            item_type VARCHAR(20) NOT NULL,
            item_id INTEGER NOT NULL,
            quantity INTEGER NOT NULL DEFAULT 1,
            unit_price REAL NOT NULL,
            total REAL NOT NULL,
            sold_at DATETIME NOT NULL,
            source_ref VARCHAR(191) NULL,
            import_batch_id VARCHAR(36) NULL,
            UNIQUE (business_id, source_ref))");
    }

    protected function tearDown(): void
    {
        foreach (['sales', 'products', 'services'] as $table) {
            $this->db->query("DROP TABLE IF EXISTS db_{$table}");
        }
        parent::tearDown();
    }

    private function seedProduct(int $businessId, string $name, float $price, int $stock, string $status = 'active'): int
    {
        $this->db->table('products')->insert([
            'business_id' => $businessId,
            'name' => $name,
            'category' => 'General',
            'price' => $price,
            'stock_qty' => $stock,
            'status' => $status,
        ]);

        return (int) $this->db->insertID();
    }

    private function productRow(int $id): array
    {
        return $this->db->table('products')->where('id', $id)->get()->getRowArray();
    }

    private function saleRows(int $businessId): array
    {
        return $this->db->table('sales')->where('business_id', $businessId)->get()->getResultArray();
    }

    public function testCatalogImportUpdatesExistingAndCreatesNew(): void
    {
        $id = $this->seedProduct(1, 'Ballpen', 20, 5);
        $otherBizId = $this->seedProduct(2, 'Ballpen', 99, 1);

        $rows = [
            ['row' => 2, 'data' => ['name' => 'Ballpen', 'category' => 'Writing', 'price' => 25.0, 'stock_qty' => 40, 'status' => 'active']],
            ['row' => 3, 'data' => ['name' => 'Notebook', 'category' => 'General', 'price' => 50.0, 'stock_qty' => 10, 'status' => 'active']],
        ];
        $result = (new CatalogImporter($this->db))->import('product', 1, $rows, 'update', false, false);

        $this->assertSame(1, $result['summary']['created_rows']);
        $this->assertSame(1, $result['summary']['updated_rows']);
        $updated = $this->productRow($id);
        $this->assertSame(25.0, (float) $updated['price']);
        $this->assertSame(40, (int) $updated['stock_qty']);
        // Other business untouched.
        $this->assertSame(99.0, (float) $this->productRow($otherBizId)['price']);
    }

    public function testCatalogPreviewWritesNothing(): void
    {
        $id = $this->seedProduct(1, 'Ballpen', 20, 5);
        $rows = [
            ['row' => 2, 'data' => ['name' => 'Ballpen', 'category' => 'General', 'price' => 25.0, 'stock_qty' => 40, 'status' => 'active']],
        ];
        $result = (new CatalogImporter($this->db))->import('product', 1, $rows, 'update', true, false);
        $this->assertSame(1, $result['summary']['updated_rows']);
        $this->assertSame(20.0, (float) $this->productRow($id)['price']);
    }

    public function testCatalogAtomicAbortsOnAmbiguousRows(): void
    {
        $this->seedProduct(1, 'Pen', 10, 1);
        $this->seedProduct(1, 'Pen', 12, 2);
        $rows = [
            ['row' => 2, 'data' => ['name' => 'Ruler', 'category' => 'General', 'price' => 15.0, 'stock_qty' => 5, 'status' => 'active']],
            ['row' => 3, 'data' => ['name' => 'Pen', 'category' => 'General', 'price' => 10.0, 'stock_qty' => 5, 'status' => 'active']],
        ];
        $result = (new CatalogImporter($this->db))->import('product', 1, $rows, 'update', false, true);
        $this->assertTrue($result['aborted']);
        $this->assertSame(0, $result['summary']['created_rows']);
        // Ruler must not have been created.
        $this->assertSame(2, (int) $this->db->table('products')->where('business_id', 1)->countAllResults());
    }

    public function testSalesImportAutoCreatesWithoutDeductingStock(): void
    {
        $id = $this->seedProduct(1, 'Ballpen', 20, 10);
        $rows = [
            ['row' => 2, 'data' => ['name' => 'Ballpen', 'item_type' => 'product', 'sold_at' => '2026-01-15 09:00:00', 'quantity' => 3, 'unit_price' => 18.0, 'total' => 54.0, 'source_ref' => 'OLD-1']],
            ['row' => 3, 'data' => ['name' => 'Notebook', 'item_type' => 'product', 'sold_at' => '2026-01-16 09:00:00', 'quantity' => 1, 'unit_price' => 50.0, 'total' => 50.0, 'source_ref' => 'OLD-2']],
        ];
        $result = (new SalesImporter($this->db))->import(1, 7, $rows, [
            'missing_item_action' => 'create',
            'duplicate_action' => 'skip',
            'deduct_stock' => false,
        ], false, false);

        $this->assertSame(2, $result['summary']['sales_imported']);
        $this->assertSame(1, $result['summary']['items_created']);
        $this->assertSame(10, (int) $this->productRow($id)['stock_qty']); // unchanged
        $sales = $this->saleRows(1);
        $this->assertCount(2, $sales);
        $this->assertSame(18.0, (float) $sales[0]['unit_price']); // historical price snapshotted
        $this->assertNotEmpty($sales[0]['import_batch_id']);
    }

    public function testSalesReimportSkipsBySourceRef(): void
    {
        $this->seedProduct(1, 'Ballpen', 20, 10);
        $rows = [
            ['row' => 2, 'data' => ['name' => 'Ballpen', 'item_type' => 'product', 'sold_at' => '2026-01-15 09:00:00', 'quantity' => 1, 'unit_price' => 20.0, 'total' => 20.0, 'source_ref' => 'OLD-1']],
        ];
        $options = ['missing_item_action' => 'reject', 'duplicate_action' => 'skip', 'deduct_stock' => false];
        (new SalesImporter($this->db))->import(1, 7, $rows, $options, false, false);
        $second = (new SalesImporter($this->db))->import(1, 7, $rows, $options, false, false);

        $this->assertSame(0, $second['summary']['sales_imported']);
        $this->assertSame(1, $second['summary']['skipped_rows']);
        $this->assertCount(1, $this->saleRows(1));
    }

    public function testSalesDeductStockAndInsufficientFailsRow(): void
    {
        $id = $this->seedProduct(1, 'Ballpen', 20, 3);
        $rows = [
            ['row' => 2, 'data' => ['name' => 'Ballpen', 'item_type' => 'product', 'sold_at' => '2026-01-15 09:00:00', 'quantity' => 2, 'unit_price' => 20.0, 'total' => 40.0, 'source_ref' => null]],
            ['row' => 3, 'data' => ['name' => 'Ballpen', 'item_type' => 'product', 'sold_at' => '2026-01-15 10:00:00', 'quantity' => 2, 'unit_price' => 20.0, 'total' => 40.0, 'source_ref' => null]],
        ];
        $result = (new SalesImporter($this->db))->import(1, 7, $rows, [
            'missing_item_action' => 'reject',
            'duplicate_action' => 'skip',
            'deduct_stock' => true,
        ], false, false);

        $this->assertSame(1, $result['summary']['sales_imported']);
        $this->assertCount(1, $result['errors']);
        $this->assertSame(1, (int) $this->productRow($id)['stock_qty']); // 3 - 2, second row rejected
    }
}
