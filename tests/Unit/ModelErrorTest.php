<?php

namespace Tests\Unit;

use App\Models\ProductModel;
use App\Models\SaleModel;
use PHPUnit\Framework\TestCase;

class ModelErrorTest extends TestCase
{
    public function testProductModelCanBeInstantiated(): void
    {
        $model = new ProductModel();
        $this->assertInstanceOf(ProductModel::class, $model);
        $this->assertTrue(method_exists($model, 'countsForBusiness'));
        $this->assertTrue(method_exists($model, 'topForBusiness'));
        $this->assertTrue(method_exists($model, 'revenueForBusiness'));
    }

    public function testSaleModelCanBeInstantiated(): void
    {
        $model = new SaleModel();
        $this->assertInstanceOf(SaleModel::class, $model);
        $this->assertTrue(method_exists($model, 'revenueSummary'));
        $this->assertTrue(method_exists($model, 'bestProduct'));
        $this->assertTrue(method_exists($model, 'bestService'));
        $this->assertTrue(method_exists($model, 'trend'));
        $this->assertTrue(method_exists($model, 'topItems'));
        $this->assertTrue(method_exists($model, 'categoryBreakdown'));
    }

    public function testModelMethodsExist(): void
    {
        $productModel = new ProductModel();
        $saleModel = new SaleModel();

        $this->assertTrue(method_exists($productModel, 'countsForBusiness'));
        $this->assertTrue(method_exists($productModel, 'topForBusiness'));
        $this->assertTrue(method_exists($productModel, 'revenueForBusiness'));

        $this->assertTrue(method_exists($saleModel, 'revenueSummary'));
        $this->assertTrue(method_exists($saleModel, 'bestProduct'));
        $this->assertTrue(method_exists($saleModel, 'bestService'));
        $this->assertTrue(method_exists($saleModel, 'trend'));
        $this->assertTrue(method_exists($saleModel, 'topItems'));
        $this->assertTrue(method_exists($saleModel, 'categoryBreakdown'));
    }
}
