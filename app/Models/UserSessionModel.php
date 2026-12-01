<?php

namespace App\Models;

use CodeIgniter\Model;

class UserSessionModel extends Model
{
    protected $table            = 'user_sessions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['session_hash', 'user_id', 'ip_address', 'user_agent', 'expires_at', 'last_seen_at', 'revoked_at'];

    public function activeForUser(int $userId): array
    {
        return $this->db->query(
            'SELECT id, ip_address, user_agent, created_at, last_seen_at, expires_at, session_hash
             FROM user_sessions WHERE user_id = ? AND revoked_at IS NULL AND expires_at > NOW()
             ORDER BY last_seen_at DESC, created_at DESC',
            [$userId]
        )->getResultArray();
    }

    public function findForUser(int $sessionId, int $userId): ?array
    {
        return $this->where('id', $sessionId)->where('user_id', $userId)->first();
    }
}