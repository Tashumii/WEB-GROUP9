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
    protected $allowedFields    = ['business_id', 'recorded_by', 'item_type', 'item_id', 'quantity', 'unit_price', 'total', 'sold_at', 'source_ref', 'import_batch_id'];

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

    public function listHistory(int $businessId, string $range, string $dateFrom, string $dateTo, string $type, string $search): array
    {
        $builder = $this->db->table('sales s')
            ->select(
                "s.id, s.business_id, s.item_type, s.item_id, s.quantity, s.unit_price, s.total, s.sold_at, s.recorded_by, s.source_ref,
                 u.username AS recorded_by_name,
                 CASE WHEN s.item_type = 'product' THEN COALESCE(p.name, 'Unknown Product')
                      WHEN s.item_type = 'service' THEN COALESCE(sv.name, 'Unknown Service') ELSE 'Unknown' END AS item_name",
                false
            )
            ->join('products p', "s.item_type = 'product' AND s.item_id = p.id AND p.business_id = s.business_id", 'left', false)
            ->join('services sv', "s.item_type = 'service' AND s.item_id = sv.id AND sv.business_id = s.business_id", 'left', false)
            ->join('users u', 'u.id = s.recorded_by', 'left', false)
            ->where('s.business_id', $businessId);

        if ($range === 'today') {
            $builder->where('DATE(s.sold_at) = CURDATE()', null, false);
        } elseif ($range === 'week') {
            $builder->where('s.sold_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)', null, false);
        } elseif ($range === 'month') {
            $builder->where('MONTH(s.sold_at) = MONTH(CURDATE()) AND YEAR(s.sold_at) = YEAR(CURDATE())', null, false);
        } elseif ($dateFrom !== '' && $dateTo !== '') {
            $builder->where('DATE(s.sold_at) >=', $dateFrom);
            $builder->where('DATE(s.sold_at) <=', $dateTo);
        } elseif ($dateFrom !== '') {
            $builder->where('DATE(s.sold_at) >=', $dateFrom);
        } elseif ($dateTo !== '') {
            $builder->where('DATE(s.sold_at) <=', $dateTo);
        }
        if (in_array($type, ['product', 'service'], true)) {
            $builder->where('s.item_type', $type);
        }
        if ($search !== '') {
            $builder->groupStart()
                ->groupStart()->where('s.item_type', 'product')->like('p.name', $search)->groupEnd()
                ->orGroupStart()->where('s.item_type', 'service')->like('sv.name', $search)->groupEnd()
                ->groupEnd();
        }

        return $builder->orderBy('s.sold_at', 'DESC')->orderBy('s.id', 'DESC')->get()->getResultArray();
    }

    public function comparisonByBusinesses(array $allowedIds, string $dateFrom, string $dateTo): array
    {
        $allowedIds = array_values(array_map('intval', $allowedIds));
        if ($allowedIds === []) {
            return [];
        }

        return $this->db->table('businesses b')
            ->select(
                "b.id AS business_id, b.name AS business_name,
                 COALESCE(SUM(s.total), 0) AS total_revenue, COUNT(s.id) AS sales_count,
                 COALESCE(SUM(CASE WHEN s.item_type = 'product' THEN s.total ELSE 0 END), 0) AS product_revenue,
                 COALESCE(SUM(CASE WHEN s.item_type = 'service' THEN s.total ELSE 0 END), 0) AS service_revenue",
                false
            )
            ->join(
                'sales s',
                's.business_id = b.id AND DATE(s.sold_at) >= ' . $this->db->escape($dateFrom) . ' AND DATE(s.sold_at) <= ' . $this->db->escape($dateTo),
                'left',
                false
            )
            ->whereIn('b.id', $allowedIds)
            ->groupBy(['b.id', 'b.name'])
            ->orderBy('b.id', 'ASC')
            ->get()
            ->getResultArray();
    }
}