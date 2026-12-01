<?php

namespace App\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\SaleModel;
use App\Models\BusinessModel;
use DateTime;

class Analytics extends ApiController
{
    public function index()
    {
        if ($this->method() !== 'GET') {
            return $this->jsonError('Method not allowed', 405);
        }

        return $this->dispatch(function (array $body, ?int $userId, ?int $businessId) {
            $dateFrom = trim((string) ($this->request->getGet('date_from') ?? $this->request->getGet('from') ?? ''));
            $dateTo = trim((string) ($this->request->getGet('date_to') ?? $this->request->getGet('to') ?? ''));
            $compare = $this->request->getGet('compare') === 'true';

            if ($dateFrom !== '' && ! $this->isValidDate($dateFrom)) {
                throw new ApiException('Invalid date_from format', 400);
            }
            if ($dateTo !== '' && ! $this->isValidDate($dateTo)) {
                throw new ApiException('Invalid date_to format', 400);
            }
            if ($dateFrom === '' || $dateTo === '') {
                $dateFrom = date('Y-m-01');
                $dateTo = date('Y-m-t');
            }
            if ($dateFrom > $dateTo) {
                throw new ApiException('date_from cannot be after date_to', 400);
            }
            if ((new DateTime($dateFrom))->diff(new DateTime($dateTo))->days > 366) {
                throw new ApiException('Date range cannot exceed 366 days', 400);
            }

            $saleModel = new SaleModel();
            $revStats = $saleModel->revenueSummary((int) $businessId, $dateFrom, $dateTo);
            $totalRevenue = (float) $revStats['total_revenue'];
            $productRevenue = (float) $revStats['product_revenue'];
            $serviceRevenue = (float) $revStats['service_revenue'];
            $productPercentage = $totalRevenue > 0 ? (int) round(($productRevenue / $totalRevenue) * 100) : 0;
            $servicePercentage = $totalRevenue > 0 ? 100 - $productPercentage : 0;

            $bestProduct = $saleModel->bestProduct((int) $businessId, $dateFrom, $dateTo);
            $bestService = $saleModel->bestService((int) $businessId, $dateFrom, $dateTo);

            $trendRows = $saleModel->trend((int) $businessId, $dateFrom, $dateTo);
            $trendMap = [];
            $bestDay = null;
            foreach ($trendRows as $row) {
                $trendMap[$row['sale_date']] = (float) $row['daily_total'];
                if ($bestDay === null || (float) $row['daily_total'] > $bestDay['revenue']) {
                    $bestDay = ['date' => $row['sale_date'], 'revenue' => (float) $row['daily_total']];
                }
            }
            $labels = [];
            $revenueSeries = [];
            $start = strtotime($dateFrom);
            $end = strtotime($dateTo);
            for ($timestamp = $start; $timestamp <= $end; $timestamp = strtotime('+1 day', $timestamp)) {
                $date = date('Y-m-d', $timestamp);
                $labels[] = date('M j', $timestamp);
                $revenueSeries[] = $trendMap[$date] ?? 0;
            }

            $topItems = $saleModel->topItems((int) $businessId, $dateFrom, $dateTo);
            $rankedTop = [];
            foreach ($topItems as $index => $item) {
                $rankedTop[] = [
                    'rank' => $index + 1,
                    'name' => $item['item_name'],
                    'type' => ucfirst($item['item_type']),
                    'units' => (int) $item['total_units'],
                    'revenue' => (float) $item['total_revenue'],
                ];
            }

            $categoryRows = $saleModel->categoryBreakdown((int) $businessId, $dateFrom, $dateTo);
            $categoryBreakdown = [];
            foreach ($categoryRows as $row) {
                $categoryBreakdown[] = [
                    'category' => $row['category'],
                    'revenue' => (float) $row['revenue'],
                    'units' => (int) $row['units'],
                ];
            }

            $comparison = [];
            if ($compare) {
                $allowedIds = array_column($this->auth->memberships((int) $userId), 'business_id');
                if ($allowedIds === []) {
                    throw new ApiException('No business assigned to this account', 403);
                }
                $placeholders = implode(',', array_fill(0, count($allowedIds), '?'));
                $comparisonRows = $this->db->query(
                    "SELECT b.id AS business_id, b.name AS business_name,
                     COALESCE(SUM(s.total), 0) AS total_revenue, COUNT(s.id) AS sales_count,
                     COALESCE(SUM(CASE WHEN s.item_type = 'product' THEN s.total ELSE 0 END), 0) AS product_revenue,
                     COALESCE(SUM(CASE WHEN s.item_type = 'service' THEN s.total ELSE 0 END), 0) AS service_revenue
                     FROM businesses b LEFT JOIN sales s ON s.business_id = b.id AND DATE(s.sold_at) BETWEEN ? AND ?
                     WHERE b.id IN ({$placeholders}) GROUP BY b.id, b.name ORDER BY b.id ASC",
                    array_merge([$dateFrom, $dateTo], $allowedIds)
                )->getResultArray();
                foreach ($comparisonRows as $row) {
                    $comparison[] = [
                        'business_id' => (int) $row['business_id'],
                        'name' => $row['business_name'],
                        'total_revenue' => (float) $row['total_revenue'],
                        'sales_count' => (int) $row['sales_count'],
                        'product_revenue' => (float) $row['product_revenue'],
                        'service_revenue' => (float) $row['service_revenue'],
                    ];
                }
            }

            return $this->json([
                'success' => true,
                'period' => ['from' => $dateFrom, 'to' => $dateTo],
                'kpi' => [
                    'total_revenue' => $totalRevenue,
                    'total_transactions' => (int) $revStats['total_transactions'],
                    'total_units' => (int) $revStats['total_units'],
                    'avg_order_value' => (int) $revStats['total_transactions'] > 0 ? round($totalRevenue / (int) $revStats['total_transactions'], 2) : 0,
                    'product_revenue' => $productRevenue,
                    'service_revenue' => $serviceRevenue,
                    'product_percentage' => $productPercentage,
                    'service_percentage' => $servicePercentage,
                    'best_product' => $bestProduct ? [
                        'name' => $bestProduct['name'], 'revenue' => (float) $bestProduct['revenue'], 'units' => (int) $bestProduct['units'],
                    ] : null,
                    'best_service' => $bestService ? [
                        'name' => $bestService['name'], 'revenue' => (float) $bestService['revenue'], 'units' => (int) $bestService['units'],
                    ] : null,
                    'best_day' => $bestDay,
                ],
                'chart' => [
                    'labels' => $labels,
                    'revenue_series' => $revenueSeries,
                    'products_percentage' => $productPercentage,
                    'services_percentage' => $servicePercentage,
                ],
                'top_items' => $rankedTop,
                'category_breakdown' => $categoryBreakdown,
                'comparison' => $comparison,
            ]);
        });
    }
}
