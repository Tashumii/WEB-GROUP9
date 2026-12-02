<?php

namespace App\Controllers\Api;

use App\Exceptions\ApiException;
use App\Libraries\SalesService;
use App\Models\SaleModel;

class Sales extends ApiController
{
    public function index()
    {
        $method = $this->method();
        if ($method === 'POST') {
            return $this->dispatch(function (array $body, ?int $userId, ?int $businessId) {
                return $this->json((new SalesService($this->db))->record((int) $businessId, $userId, $body), 201);
            });
        }
        if ($method !== 'GET') {
            return $this->jsonError('Method not allowed.', 405);
        }

        return $this->dispatch(function (array $body, ?int $userId, ?int $businessId) {
            $this->auth->requireRole((int) $businessId, ['owner', 'admin']);
            $range = trim((string) ($this->request->getGet('range') ?? 'all'));
            $dateFrom = trim((string) ($this->request->getGet('date_from') ?? $this->request->getGet('from') ?? ''));
            $dateTo = trim((string) ($this->request->getGet('date_to') ?? $this->request->getGet('to') ?? ''));
            $type = strtolower(trim((string) ($this->request->getGet('type') ?? 'all')));
            $search = trim((string) ($this->request->getGet('search') ?? $this->request->getGet('q') ?? ''));

            if (($dateFrom !== '' && ! $this->isValidDate($dateFrom)) || ($dateTo !== '' && ! $this->isValidDate($dateTo))) {
                throw new ApiException('Invalid date format', 400);
            }
            if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
                throw new ApiException('date_from cannot be after date_to', 400);
            }


            $rows = (new SaleModel())->listHistory((int) $businessId, $range, $dateFrom, $dateTo, $type, $search);

            $formatted = [];
            $total = 0.0;
            $productTotal = 0.0;
            $serviceTotal = 0.0;
            $totalUnits = 0;
            foreach ($rows as $row) {
                $amount = (float) $row['total'];
                $total += $amount;
                $totalUnits += (int) $row['quantity'];
                if ($row['item_type'] === 'product') {
                    $productTotal += $amount;
                } else {
                    $serviceTotal += $amount;
                }
                $timestamp = strtotime((string) $row['sold_at']);
                $formatted[] = [
                    'id' => (int) $row['id'],
                    'date' => date('M j', $timestamp),
                    'raw_date' => date('Y-m-d', $timestamp),
                    'time' => date('g:iA', $timestamp),
                    'item_name' => $row['item_name'],
                    'type' => ucfirst($row['item_type']),
                    'quantity' => (int) $row['quantity'],
                    'unit_price' => (float) $row['unit_price'],
                    'total' => $amount,
                ];
            }
            $productPct = $total > 0 ? (int) round(($productTotal / $total) * 100) : 0;
            $servicePct = $total > 0 ? 100 - $productPct : 0;
            return $this->json([
                'success' => true,
                'summary' => [
                    'total_amount' => $total,
                    'record_count' => count($formatted),
                    'total_units' => $totalUnits,
                    'avg_order_value' => count($formatted) > 0 ? round($total / count($formatted), 2) : 0,
                    'product_revenue' => $productTotal,
                    'service_revenue' => $serviceTotal,
                    'product_percentage' => $productPct,
                    'service_percentage' => $servicePct,
                    'percentage_label' => "{$productPct}% / {$servicePct}%",
                ],
                'sales' => $formatted,
            ]);
        });
    }
}
