<?php

namespace App\Models;

use CodeIgniter\Model;

class SaleModel extends Model
{
    protected $table            = 'sales';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['business_id', 'recorded_by', 'item_type', 'item_id', 'quantity', 'unit_price', 'total', 'sold_at'];

    public function revenueSummary(int $businessId, string $dateFrom, string $dateTo): array
    {
        return $this->db->query(
            "SELECT COALESCE(SUM(total), 0) AS total_revenue,
             COALESCE(SUM(CASE WHEN item_type = 'product' THEN total ELSE 0 END), 0) AS product_revenue,
             COALESCE(SUM(CASE WHEN item_type = 'service' THEN total ELSE 0 END), 0) AS service_revenue,
             COALESCE(SUM(quantity), 0) AS total_units,
             COUNT(*) AS total_transactions FROM sales
             WHERE business_id = ? AND DATE(sold_at) BETWEEN ? AND ?",
            [$businessId, $dateFrom, $dateTo]
        )->getRowArray() ?: [];
    }

    public function bestProduct(int $businessId, string $dateFrom, string $dateTo): ?array
    {
        return $this->db->query(
            "SELECT p.name, SUM(s.total) AS revenue, SUM(s.quantity) AS units FROM sales s
             JOIN products p ON s.item_id = p.id AND p.business_id = s.business_id
             WHERE s.business_id = ? AND s.item_type = 'product' AND DATE(s.sold_at) BETWEEN ? AND ?
             GROUP BY p.id, p.name ORDER BY revenue DESC LIMIT 1",
            [$businessId, $dateFrom, $dateTo]
        )->getRowArray();
    }

    public function bestService(int $businessId, string $dateFrom, string $dateTo): ?array
    {
        return $this->db->query(
            "SELECT sv.name, SUM(s.total) AS revenue, SUM(s.quantity) AS units FROM sales s
             JOIN services sv ON s.item_id = sv.id AND sv.business_id = s.business_id
             WHERE s.business_id = ? AND s.item_type = 'service' AND DATE(s.sold_at) BETWEEN ? AND ?
             GROUP BY sv.id, sv.name ORDER BY revenue DESC LIMIT 1",
            [$businessId, $dateFrom, $dateTo]
        )->getRowArray();
    }

    public function trend(int $businessId, string $dateFrom, string $dateTo): array
    {
        return $this->db->query(
            'SELECT DATE(sold_at) AS sale_date, SUM(total) AS daily_total FROM sales
             WHERE business_id = ? AND DATE(sold_at) BETWEEN ? AND ? GROUP BY DATE(sold_at) ORDER BY sale_date ASC',
            [$businessId, $dateFrom, $dateTo]
        )->getResultArray();
    }

    public function topItems(int $businessId, string $dateFrom, string $dateTo): array
    {
        return $this->db->query(
            "SELECT s.item_type, s.item_id,
             CASE WHEN s.item_type = 'product' THEN COALESCE(p.name, 'Product')
                  WHEN s.item_type = 'service' THEN COALESCE(sv.name, 'Service') END AS item_name,
             SUM(s.quantity) AS total_units, SUM(s.total) AS total_revenue
             FROM sales s LEFT JOIN products p ON s.item_type = 'product' AND s.item_id = p.id AND p.business_id = s.business_id
             LEFT JOIN services sv ON s.item_type = 'service' AND s.item_id = sv.id AND sv.business_id = s.business_id
             WHERE s.business_id = ? AND DATE(s.sold_at) BETWEEN ? AND ?
             GROUP BY s.item_type, s.item_id, item_name ORDER BY total_revenue DESC LIMIT 5",
            [$businessId, $dateFrom, $dateTo]
        )->getResultArray();
    }

    public function categoryBreakdown(int $businessId, string $dateFrom, string $dateTo): array
    {
        return $this->db->query(
            "SELECT COALESCE(p.category, 'Uncategorized') AS category,
             SUM(s.total) AS revenue, SUM(s.quantity) AS units
             FROM sales s LEFT JOIN products p ON s.item_type = 'product' AND s.item_id = p.id AND p.business_id = s.business_id
             WHERE s.business_id = ? AND s.item_type = 'product' AND DATE(s.sold_at) BETWEEN ? AND ?
             GROUP BY COALESCE(p.category, 'Uncategorized') ORDER BY revenue DESC LIMIT 8",
            [$businessId, $dateFrom, $dateTo]
        )->getResultArray();
    }
}