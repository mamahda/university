<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table         = 'users';
    protected $returnType    = 'array';
    protected $allowedFields = ['name', 'email', 'password', 'phone', 'role_id', 'status', 'reset_token', 'reset_expires'];
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;
}
