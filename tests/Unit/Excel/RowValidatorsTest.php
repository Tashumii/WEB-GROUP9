<?php

namespace Tests\Unit\Excel;

use App\Libraries\Excel\RowValidators;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class RowValidatorsTest extends TestCase
{
    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new DateTimeImmutable('2026-12-15 12:00:00', new \DateTimeZone('Asia/Manila'));
    }

    public function testProductDefaults(): void
    {
        $result = RowValidators::validateProductRow(['name' => 'Ballpen', 'price' => '25']);
        $this->assertSame([], $result['errors']);
        $this->assertSame('General', $result['data']['category']);
        $this->assertSame(0, $result['data']['stock_qty']);
        $this->assertSame('active', $result['data']['status']);
        $this->assertSame(25.0, $result['data']['price']);
    }

    public function testProductPesoStringPrice(): void
    {
        $result = RowValidators::validateProductRow(['name' => 'Book', 'price' => '₱1,234.56', 'stock_qty' => '10']);
        $this->assertSame([], $result['errors']);
        $this->assertSame(1234.56, $result['data']['price']);
        $this->assertSame(10, $result['data']['stock_qty']);
    }

    public function testProductErrorsAreNotTruncated(): void
    {
        $result = RowValidators::validateProductRow(['name' => str_repeat('a', 256), 'price' => -5, 'stock_qty' => 1.5, 'status' => 'maybe']);
        $this->assertNull($result['data']);
        $fields = array_column($result['errors'], 'field');
        $this->assertContains('name', $fields);
        $this->assertContains('price', $fields);
        $this->assertContains('stock_qty', $fields);
        $this->assertContains('status', $fields);
    }

    public function testServiceDefaults(): void
    {
        $result = RowValidators::validateServiceRow(['name' => 'Photocopy', 'price' => 5, 'status' => 'available']);
        $this->assertSame([], $result['errors']);
        $this->assertSame('Page', $result['data']['charged_per']);
        $this->assertSame('active', $result['data']['status']);
    }

    public function testSaleHappyPathComputesTotal(): void
    {
        $result = RowValidators::validateSaleRow([
            'name' => 'Ballpen', 'item_type' => 'Products', 'sold_at' => '2026-01-15 09:30:00',
            'quantity' => 2, 'unit_price' => 25, 'source_ref' => ' REF-1 ',
        ], $this->now);
        $this->assertSame([], $result['errors']);
        $this->assertSame('product', $result['data']['item_type']);
        $this->assertSame(50.0, $result['data']['total']);
        $this->assertSame('REF-1', $result['data']['source_ref']);
        $this->assertSame('2026-01-15 09:30:00', $result['data']['sold_at']);
    }

    public function testSaleTotalMismatchIsError(): void
    {
        $result = RowValidators::validateSaleRow([
            'name' => 'Ballpen', 'item_type' => 'product', 'sold_at' => '2026-01-15',
            'quantity' => 2, 'unit_price' => 25, 'total' => 999,
        ], $this->now);
        $this->assertNull($result['data']);
        $this->assertContains('total', array_column($result['errors'], 'field'));
    }

    public function testSaleFutureDateRejected(): void
    {
        $result = RowValidators::validateSaleRow([
            'name' => 'Ballpen', 'item_type' => 'product', 'sold_at' => '2027-01-15',
            'quantity' => 1, 'unit_price' => 25,
        ], $this->now);
        $this->assertNull($result['data']);
        $this->assertContains('sold_at', array_column($result['errors'], 'field'));
    }

    public function testSaleExcelSerialDateAccepted(): void
    {
        // Excel serial for 2026-01-16 (1900 date system), computed not hardcoded.
        $serial = \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTimeImmutable('2026-01-16 00:00:00', new \DateTimeZone('UTC')));
        $result = RowValidators::validateSaleRow([
            'name' => 'Ballpen', 'item_type' => 'product', 'sold_at' => $serial,
            'quantity' => 1, 'unit_price' => 25,
        ], $this->now);
        $this->assertSame([], $result['errors']);
        $this->assertStringStartsWith('2026-01-16', $result['data']['sold_at']);
    }

    public function testSaleAmbiguousDateRejected(): void
    {
        // 03/04/2026 could be Mar 4 or Apr 3 — must not guess.
        $result = RowValidators::validateSaleRow([
            'name' => 'Ballpen', 'item_type' => 'product', 'sold_at' => '04/03/2026',
            'quantity' => 1, 'unit_price' => 25,
        ], $this->now);
        $this->assertNull($result['data']);
    }

    public function testSaleFractionalQuantityRejected(): void
    {
        $result = RowValidators::validateSaleRow([
            'name' => 'Ballpen', 'item_type' => 'service', 'sold_at' => '2026-01-15',
            'quantity' => 1.5, 'unit_price' => 25,
        ], $this->now);
        $this->assertNull($result['data']);
        $this->assertContains('quantity', array_column($result['errors'], 'field'));
    }
}
