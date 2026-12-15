<?php

namespace Tests\Unit\Excel;

use App\Libraries\Excel\HeaderMapper;
use PHPUnit\Framework\TestCase;

class HeaderMapperTest extends TestCase
{
    public function testNormalizeHandlesBomCaseAndSeparators(): void
    {
        $this->assertSame('unit_price', HeaderMapper::normalize("\xEF\xBB\xBF Unit  Price "));
        $this->assertSame('stock_qty', HeaderMapper::normalize('Stock-Qty'));
        $this->assertSame('', HeaderMapper::normalize('   '));
    }

    public function testMapIsOrderFreeWithAliases(): void
    {
        $result = HeaderMapper::map(['Qty', 'Date', 'Price', 'Item Name', 'Type', 'Note'], 'sales');
        $this->assertNull($result['error']);
        $this->assertSame([
            'quantity'   => 0,
            'sold_at'    => 1,
            'unit_price' => 2,
            'name'       => 3,
            'item_type'  => 4,
        ], $result['map']);
        $this->assertSame(['Note'], $result['ignored']);
    }

    public function testMissingRequiredColumnsAreNamed(): void
    {
        $result = HeaderMapper::map(['Name', 'Price'], 'sales');
        $this->assertNotNull($result['error']);
        $this->assertStringContainsString('item_type', $result['error']);
        $this->assertStringContainsString('sold_at', $result['error']);
    }

    public function testDuplicateFieldIsAnError(): void
    {
        $result = HeaderMapper::map(['Name', 'Price', 'Unit Price'], 'products');
        $this->assertNotNull($result['error']);
        $this->assertStringContainsString('Duplicate column', $result['error']);
    }

    public function testScoreRowCountsRequiredFields(): void
    {
        $this->assertSame(2, HeaderMapper::scoreRow(['Name', 'Price', 'Whatever'], 'products'));
        $this->assertSame(0, HeaderMapper::scoreRow(['Foo', 'Bar'], 'products'));
    }
}
