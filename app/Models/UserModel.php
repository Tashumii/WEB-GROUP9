<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['username', 'email', 'password_hash', 'is_active', 'must_change_password', 'two_factor_secret', 'two_factor_enabled', 'two_factor_recovery_codes', 'two_factor_last_used', 'two_factor_confirmed_at', 'last_login_at', 'updated_at'];
    protected $useTimestamps = false;
}
