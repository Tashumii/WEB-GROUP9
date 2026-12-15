<?php

namespace Tests\Unit\Excel;

use App\Libraries\Excel\ExcelReader;
use App\Libraries\Excel\ExcelWriter;
use App\Libraries\Excel\RowValidators;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Export files must be valid import files (round-trip), per user requirement.
 */
class ExcelRoundTripTest extends TestCase
{
    private string $tmp = '';

    protected function tearDown(): void
    {
        if ($this->tmp !== '' && is_file($this->tmp)) {
            unlink($this->tmp);
        }
        parent::tearDown();
    }

    public function testProductsExportReimports(): void
    {
        $this->tmp = ExcelWriter::write('Products', ['id', 'name', 'category', 'price', 'stock_qty', 'status', 'created_at'], [
            ['id' => 5, 'name' => 'Ballpen', 'category' => 'Writing', 'price' => 25.0, 'stock_qty' => 100, 'status' => 'active', 'created_at' => new DateTimeImmutable('2026-01-01 08:00:00')],
            ['id' => 6, 'name' => 'Notebook', 'category' => 'General', 'price' => 50.0, 'stock_qty' => 0, 'status' => 'inactive', 'created_at' => new DateTimeImmutable('2026-01-02 08:00:00')],
        ]);

        $read = ExcelReader::read($this->tmp, 'products');
        $this->assertCount(2, $read['rows']);
        $this->assertContains('id', $read['ignored']);
        $this->assertContains('created_at', $read['ignored']);
        foreach ($read['rows'] as $entry) {
            $result = RowValidators::validateProductRow($entry['data']);
            $this->assertSame([], $result['errors'], 'Row ' . $entry['row'] . ' should re-import cleanly');
            $this->assertNotNull($result['data']);
        }
    }

    public function testServicesExportReimports(): void
    {
        $this->tmp = ExcelWriter::write('Services', ['id', 'name', 'charged_per', 'price', 'description', 'status', 'created_at'], [
            ['id' => 3, 'name' => 'Photocopy', 'charged_per' => 'Page', 'price' => 5.0, 'description' => 'Per page', 'status' => 'active', 'created_at' => new DateTimeImmutable('2026-01-01 08:00:00')],
        ]);

        $read = ExcelReader::read($this->tmp, 'services');
        $this->assertCount(1, $read['rows']);
        $result = RowValidators::validateServiceRow($read['rows'][0]['data']);
        $this->assertSame([], $result['errors']);
        $this->assertSame('Photocopy', $result['data']['name']);
    }

    public function testSalesExportWithTotalsRowReimports(): void
    {
        $this->tmp = ExcelWriter::write(
            'Sales history',
            ['sold_at', 'item_name', 'item_type', 'quantity', 'unit_price', 'total', 'recorded_by', 'source_ref'],
            [
                ['sold_at' => new DateTimeImmutable('2026-01-15 09:30:00'), 'item_name' => 'Ballpen', 'item_type' => 'product', 'quantity' => 2, 'unit_price' => 25.0, 'total' => 50.0, 'recorded_by' => 'ruzzel672', 'source_ref' => 'OLD-1'],
                ['sold_at' => new DateTimeImmutable('2026-01-16 10:00:00'), 'item_name' => 'Photocopy', 'item_type' => 'service', 'quantity' => 10, 'unit_price' => 5.0, 'total' => 50.0, 'recorded_by' => '', 'source_ref' => ''],
            ],
            ['item_name' => 'TOTAL', 'quantity' => 12, 'total' => 100.0]
        );

        $read = ExcelReader::read($this->tmp, 'sales');
        // TOTAL footer skipped; recorded_by column ignored on import.
        $this->assertCount(2, $read['rows']);
        $this->assertContains('recorded_by', $read['ignored']);

        $now = new DateTimeImmutable('2026-12-15 12:00:00', new \DateTimeZone('Asia/Manila'));
        foreach ($read['rows'] as $entry) {
            $result = RowValidators::validateSaleRow($entry['data'], $now);
            $this->assertSame([], $result['errors'], 'Row ' . $entry['row'] . ' should re-import cleanly');
            $this->assertNotNull($result['data']);
        }
        $this->assertSame('OLD-1', RowValidators::validateSaleRow($read['rows'][0]['data'], $now)['data']['source_ref']);
    }
}
