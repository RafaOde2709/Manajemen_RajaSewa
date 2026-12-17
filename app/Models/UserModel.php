<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = ['name', 'username', 'role', 'password_hash'];

    public function findByUsername(string $username): ?array
    {
        return $this->where('username', $username)->first();
    }
}
