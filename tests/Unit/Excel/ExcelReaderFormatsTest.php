<?php

namespace Tests\Unit\Excel;

use App\Libraries\Excel\ExcelReader;
use App\Libraries\Excel\ExcelWriter;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\TestCase;

class ExcelReaderFormatsTest extends TestCase
{
    private string $tmp = '';

    protected function tearDown(): void
    {
        if ($this->tmp !== '' && is_file($this->tmp)) {
            unlink($this->tmp);
        }
        parent::tearDown();
    }

    public function testReadsXls(): void
    {
        $xlsx = ExcelWriter::write('Products', ['name', 'price'], [
            ['name' => 'Ballpen', 'price' => 25],
            ['name' => 'Notebook', 'price' => 50.5],
        ]);
        $this->tmp = tempnam(sys_get_temp_dir(), 'xls_') . '.xls';
        IOFactory::load($xlsx)->getSheet(0);
        $spreadsheet = IOFactory::load($xlsx);
        IOFactory::createWriter($spreadsheet, 'Xls')->save($this->tmp);
        unlink($xlsx);

        $read = ExcelReader::read($this->tmp, 'products');
        $this->assertCount(2, $read['rows']);
        $this->assertSame('Ballpen', $read['rows'][0]['data']['name']);
        $this->assertEquals(25, $read['rows'][0]['data']['price']);
    }

    public function testReadsCommaCsv(): void
    {
        $this->tmp = tempnam(sys_get_temp_dir(), 'csv_') . '.csv';
        file_put_contents($this->tmp, "Name,Price,Stock Qty\nBallpen,25,10\nNotebook,50,\n");

        $read = ExcelReader::read($this->tmp, 'products');
        $this->assertCount(2, $read['rows']);
        $this->assertSame('Notebook', $read['rows'][1]['data']['name']);
        $this->assertSame('stock_qty', array_search('Stock Qty', $read['detected'], true) !== false ? 'stock_qty' : '');
    }

    public function testReadsSemicolonCsvWithCp1252(): void
    {
        $this->tmp = tempnam(sys_get_temp_dir(), 'csv_') . '.csv';
        // "Café" in Windows-1252 (single-byte E9) — invalid UTF-8, must be converted.
        file_put_contents($this->tmp, "Item Name;Type;Date;Qty;Unit Price\nCaf" . chr(0xE9) . ";product;2026-01-15;2;25\n");

        $read = ExcelReader::read($this->tmp, 'sales');
        $this->assertCount(1, $read['rows']);
        $this->assertStringContainsString('Caf', (string) $read['rows'][0]['data']['name']);
        $this->assertNotSame('', (string) $read['rows'][0]['data']['name']);
    }

    public function testRejectsBinaryGarbage(): void
    {
        $this->tmp = tempnam(sys_get_temp_dir(), 'bin_') . '.csv';
        file_put_contents($this->tmp, "\x00\x01\x02not a spreadsheet");

        $this->expectException(\App\Exceptions\ApiException::class);
        ExcelReader::read($this->tmp, 'products');
    }
}
