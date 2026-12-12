<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel users name,email,password,phone,role_id,status,reset_token,reset_expires true extends Model
{
    protected $table         = '';
    protected $returnType    = 'array';
    protected $allowedFields = [''];
}
