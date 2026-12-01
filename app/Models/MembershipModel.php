<?php

namespace App\Models;

use CodeIgniter\Model;

class MembershipModel extends Model
{
    protected $table            = 'memberships';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['user_id', 'business_id', 'role', 'is_active', 'created_by'];

    public function teamMember(int $businessId, int $userId): ?array
    {
        return $this->db->query(
            'SELECT m.id AS membership_id, m.user_id, m.role, m.is_active, u.username, u.is_active AS user_active,
             u.last_login_at, u.created_at FROM memberships m JOIN users u ON u.id = m.user_id
             WHERE m.business_id = ? AND m.user_id = ? LIMIT 1',
            [$businessId, $userId]
        )->getRowArray();
    }

    public function membersForBusiness(int $businessId): array
    {
        return $this->db->query(
            "SELECT m.user_id, m.role, m.is_active, m.created_at, u.username, u.is_active AS user_active, u.last_login_at
             FROM memberships m JOIN users u ON u.id = m.user_id
             WHERE m.business_id = ? AND m.is_active = 1
             ORDER BY FIELD(m.role, 'owner', 'admin', 'staff'), u.username",
            [$businessId]
        )->getResultArray();
    }
}