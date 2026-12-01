<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table            = 'products';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['business_id', 'name', 'category', 'price', 'stock_qty', 'status'];

    public function countsForBusiness(int $businessId): array
    {
        return $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status = 'active' AND stock_qty > 10 THEN 1 ELSE 0 END) AS available,
                    SUM(CASE WHEN status = 'active' AND stock_qty <= 10 THEN 1 ELSE 0 END) AS low_stock,
                    SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) AS unavailable
             FROM products WHERE business_id = ?",
            [$businessId]
        )->getRowArray() ?: [];
    }

    public function topForBusiness(int $businessId): ?array
    {
        $row = $this->db->query(
            "SELECT p.name, SUM(s.total) AS total_revenue
             FROM sales s JOIN products p ON s.item_id = p.id AND p.business_id = s.business_id
             WHERE s.business_id = ? AND s.item_type = 'product'
             GROUP BY p.id, p.name ORDER BY total_revenue DESC LIMIT 1",
            [$businessId]
        )->getRowArray();
        return $row ?: null;
    }

    public function revenueForBusiness(int $businessId): float
    {
        $row = $this->db->query(
            "SELECT COALESCE(SUM(total), 0) AS revenue FROM sales WHERE business_id = ? AND item_type = 'product'",
            [$businessId]
        )->getRowArray();
        return (float) ($row['revenue'] ?? 0);
    }
}