<?php

namespace App\Models;

use CodeIgniter\Model;

class ServiceModel extends Model
{
    protected $table            = 'services';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['business_id', 'name', 'charged_per', 'price', 'description', 'status'];

    public function countsForBusiness(int $businessId): array
    {
        return $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS available,
                    SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) AS unavailable
             FROM services WHERE business_id = ?",
            [$businessId]
        )->getRowArray() ?: [];
    }

    public function topForBusiness(int $businessId): ?array
    {
        $row = $this->db->query(
            "SELECT sv.name, SUM(s.total) AS total_revenue
             FROM sales s JOIN services sv ON s.item_id = sv.id AND sv.business_id = s.business_id
             WHERE s.business_id = ? AND s.item_type = 'service'
             GROUP BY sv.id, sv.name ORDER BY total_revenue DESC LIMIT 1",
            [$businessId]
        )->getRowArray();
        return $row ?: null;
    }

    public function revenueForBusiness(int $businessId): float
    {
        $row = $this->db->query(
            "SELECT COALESCE(SUM(total), 0) AS revenue FROM sales WHERE business_id = ? AND item_type = 'service'",
            [$businessId]
        )->getRowArray();
        return (float) ($row['revenue'] ?? 0);
    }
}