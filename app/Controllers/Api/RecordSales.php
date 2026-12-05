<?php

namespace App\Controllers\Api;

use App\Libraries\SalesService;
use App\Models\ProductModel;
use App\Models\ServiceModel;

class RecordSales extends ApiController
{
    public function index()
    {
        $method = $this->method();
        if ($method === 'GET') {
            return $this->dispatch(function (array $body, ?int $userId, ?int $businessId) {
                $productModel = new ProductModel();
                $serviceModel = new ServiceModel();
                $products = $productModel->select('id, name, category, price, stock_qty')->where(['business_id' => $businessId, 'status' => 'active'])->orderBy('name', 'ASC')->findAll();
                $services = $serviceModel->select('id, name, charged_per, price')->where(['business_id' => $businessId, 'status' => 'active'])->orderBy('name', 'ASC')->findAll();
                return $this->json([
                    'success' => true,
                    'products' => array_map(static fn (array $p): array => [
                        'id' => (int) $p['id'], 'name' => $p['name'], 'category' => $p['category'],
                        'price' => (float) $p['price'], 'stock' => (int) $p['stock_qty'], 'type' => 'Product',
                    ], $products),
                    'services' => array_map(static fn (array $s): array => [
                        'id' => (int) $s['id'], 'name' => $s['name'], 'charged_per' => $s['charged_per'],
                        'price' => (float) $s['price'], 'type' => 'Service',
                    ], $services),
                ]);
            });
        }
        if ($method !== 'POST') {
            return $this->jsonError('Method not allowed.', 405);
        }
        return $this->dispatch(function (array $body, ?int $userId, ?int $businessId) {
            $salesService = new SalesService($this->db);
            if (($body['action'] ?? '') === 'undo') {
                $saleIds = isset($body['sale_ids']) && is_array($body['sale_ids']) ? $body['sale_ids'] : [];
                return $this->json($salesService->undoSales((int) $businessId, $saleIds));
            }
            return $this->json($salesService->record((int) $businessId, $userId, $body), 201);
        });
    }
}
