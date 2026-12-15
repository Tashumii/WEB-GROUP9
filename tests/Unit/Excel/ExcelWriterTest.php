<?php

namespace Tests\Unit\Excel;

use App\Libraries\Excel\ExcelReader;
use App\Libraries\Excel\ExcelWriter;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\TestCase;

class ExcelWriterTest extends TestCase
{
    public function testRoundTripAndFormulaEscaping(): void
    {
        $path = ExcelWriter::write('Products', ['name', 'price'], [
            ['name' => '=2+5+cmd', 'price' => 12.5],
            ['name' => 'Ballpen', 'price' => 25],
        ]);
        try {
            $read = ExcelReader::read($path, 'products');
            $this->assertCount(2, $read['rows']);
            $this->assertSame("'=2+5+cmd", $read['rows'][0]['data']['name']);
            $this->assertEquals(12.5, $read['rows'][0]['data']['price']);
        } finally {
            @unlink($path);
        }
    }

    public function testTotalsRowWritten(): void
    {
        $path = ExcelWriter::write('Sales', ['item_name', 'quantity', 'total'], [
            ['item_name' => 'Ballpen', 'quantity' => 2, 'total' => 50.0],
        ], ['item_name' => 'TOTAL', 'quantity' => 2, 'total' => 50.0]);
        try {
            $sheet = IOFactory::load($path)->getSheet(0);
            $this->assertSame('TOTAL', $sheet->getCell('A3')->getValue());
            $this->assertEquals(50.0, $sheet->getCell('C3')->getValue());
        } finally {
            @unlink($path);
        }
    }

    public function testEscapePrefix(): void
    {
        $this->assertSame("'=SUM(A1)", ExcelWriter::escape('=SUM(A1)'));
        $this->assertSame("'-5", ExcelWriter::escape('-5'));
        $this->assertSame('Ballpen', ExcelWriter::escape('Ballpen'));
    }
}
