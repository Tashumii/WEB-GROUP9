<?php

namespace Tests\Unit\Excel;

use App\Libraries\Excel\CatalogImportPlanner;
use App\Libraries\Excel\SalesImportPlanner;
use PHPUnit\Framework\TestCase;

class PlannerTest extends TestCase
{
    public function testCatalogCreateUpdateSkip(): void
    {
        $existing = ['ballpen' => [['id' => 7, 'name' => 'Ballpen']]];
        $rows = [
            ['row' => 2, 'data' => ['name' => 'Ballpen', 'price' => 30]],
            ['row' => 3, 'data' => ['name' => 'Notebook', 'price' => 50]],
        ];

        $update = CatalogImportPlanner::plan($rows, $existing, 'update');
        $this->assertSame(1, $update['summary']['created_rows']);
        $this->assertSame(1, $update['summary']['updated_rows']);
        $this->assertSame(7, $update['actions'][0]['target_id']);

        $skip = CatalogImportPlanner::plan($rows, $existing, 'skip');
        $this->assertSame(1, $skip['summary']['skipped_rows']);
        $this->assertSame('skip', $skip['actions'][0]['action']);
    }

    public function testCatalogAmbiguousAndWithinFileSequencing(): void
    {
        $existing = ['pen' => [['id' => 1, 'name' => 'Pen'], ['id' => 2, 'name' => 'pen ']]];
        // normalizeName trims/collapses: make both map to same key in fixture.
        $existing = ['pen' => [['id' => 1, 'name' => 'Pen'], ['id' => 2, 'name' => 'Pen']]];
        $rows = [
            ['row' => 2, 'data' => ['name' => 'Pen', 'price' => 10]],
            ['row' => 3, 'data' => ['name' => 'Ruler', 'price' => 15]],
            ['row' => 4, 'data' => ['name' => ' ruler ', 'price' => 20]],
        ];
        $plan = CatalogImportPlanner::plan($rows, $existing, 'update');
        $this->assertCount(1, $plan['errors']);
        // Row 4 updates the row created at row 3 (temp reference).
        $this->assertSame('update', $plan['actions'][2]['action']);
        $this->assertNotNull($plan['actions'][2]['target_temp']);
    }

    public function testSalesAutoCreateAndRefDedupe(): void
    {
        $rows = [
            ['row' => 2, 'data' => ['name' => 'Ballpen', 'item_type' => 'product', 'sold_at' => '2026-01-15 09:00:00', 'quantity' => 2, 'unit_price' => 25, 'total' => 50.0, 'source_ref' => 'R1']],
            ['row' => 3, 'data' => ['name' => 'Ballpen', 'item_type' => 'product', 'sold_at' => '2026-01-16 09:00:00', 'quantity' => 1, 'unit_price' => 25, 'total' => 25.0, 'source_ref' => 'R1']],
            ['row' => 4, 'data' => ['name' => 'Photocopy', 'item_type' => 'service', 'sold_at' => '2026-01-16 10:00:00', 'quantity' => 3, 'unit_price' => 5, 'total' => 15.0, 'source_ref' => null]],
        ];
        $plan = SalesImportPlanner::plan($rows, [], [], [], [
            'missing_item_action' => 'create',
            'duplicate_action'    => 'skip',
            'deduct_stock'        => false,
        ]);
        $this->assertSame(2, $plan['summary']['sales_imported']);
        $this->assertSame(2, $plan['summary']['items_created']);
        $this->assertSame(1, $plan['summary']['skipped_rows']);
        $this->assertSame([], $plan['errors']);
        $this->assertSame(25.0, $plan['actions'][0]['item']['create_data']['price']);
    }

    public function testSalesRejectMissingAndStockSimulation(): void
    {
        $products = ['ballpen' => [['id' => 5, 'name' => 'Ballpen', 'status' => 'active', 'stock_qty' => 3]]];
        $rows = [
            ['row' => 2, 'data' => ['name' => 'Ballpen', 'item_type' => 'product', 'sold_at' => '2026-01-15 09:00:00', 'quantity' => 2, 'unit_price' => 25, 'total' => 50.0, 'source_ref' => null]],
            ['row' => 3, 'data' => ['name' => 'Ballpen', 'item_type' => 'product', 'sold_at' => '2026-01-15 10:00:00', 'quantity' => 2, 'unit_price' => 25, 'total' => 50.0, 'source_ref' => null]],
            ['row' => 4, 'data' => ['name' => 'Unknown', 'item_type' => 'product', 'sold_at' => '2026-01-15 11:00:00', 'quantity' => 1, 'unit_price' => 10, 'total' => 10.0, 'source_ref' => null]],
        ];
        $plan = SalesImportPlanner::plan($rows, $products, [], [], [
            'missing_item_action' => 'reject',
            'duplicate_action'    => 'skip',
            'deduct_stock'        => true,
        ]);
        // Row 2 deducts 2 (leaves 1), row 3 needs 2 -> error; row 4 unknown -> error.
        $this->assertSame(1, $plan['summary']['sales_imported']);
        $this->assertSame(2, $plan['summary']['stock_deducted_units']);
        $this->assertCount(2, $plan['errors']);
    }

    public function testSalesCrossTypeIsolationAndInactiveCount(): void
    {
        $products = ['print' => [['id' => 1, 'name' => 'Print', 'status' => 'inactive', 'stock_qty' => 9]]];
        $rows = [
            ['row' => 2, 'data' => ['name' => 'Print', 'item_type' => 'service', 'sold_at' => '2026-01-15 09:00:00', 'quantity' => 1, 'unit_price' => 5, 'total' => 5.0, 'source_ref' => null]],
            ['row' => 3, 'data' => ['name' => 'Print', 'item_type' => 'product', 'sold_at' => '2026-01-15 09:00:00', 'quantity' => 1, 'unit_price' => 5, 'total' => 5.0, 'source_ref' => null]],
        ];
        $plan = SalesImportPlanner::plan($rows, $products, [], [], [
            'missing_item_action' => 'reject',
            'duplicate_action'    => 'skip',
            'deduct_stock'        => false,
        ]);
        $this->assertSame(1, $plan['summary']['sales_imported']);
        $this->assertSame(1, $plan['summary']['inactive_item_rows']);
        $this->assertCount(1, $plan['errors']); // service Print not in services catalog
    }

    public function testCatalogExampleRowIsRejected(): void
    {
        $rows = [
            ['row' => 2, 'data' => ['name' => 'EXAMPLE Ballpen', 'price' => 25]],
            ['row' => 3, 'data' => ['name' => 'Real Pen', 'price' => 10]],
        ];
        $plan = CatalogImportPlanner::plan($rows, [], 'update');
        $this->assertCount(1, $plan['errors']);
        $this->assertStringContainsString('EXAMPLE', $plan['errors'][0]['message']);
        $this->assertSame(1, $plan['summary']['created_rows']);
    }

    public function testSalesExampleRowIsRejected(): void
    {
        $rows = [
            ['row' => 2, 'data' => ['name' => 'EXAMPLE Ballpen', 'item_type' => 'product', 'sold_at' => '2026-01-15 09:00:00', 'quantity' => 2, 'unit_price' => 25, 'total' => 50.0, 'source_ref' => 'EXAMPLE-001']],
        ];
        $plan = SalesImportPlanner::plan($rows, [], [], [], [
            'missing_item_action' => 'create',
            'duplicate_action'    => 'skip',
            'deduct_stock'        => false,
        ]);
        $this->assertCount(1, $plan['errors']);
        $this->assertSame(0, $plan['summary']['sales_imported']);
        $this->assertSame(0, $plan['summary']['items_created']);
    }
}
