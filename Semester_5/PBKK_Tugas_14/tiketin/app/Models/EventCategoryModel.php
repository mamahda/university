<?php

namespace App\Models;

use CodeIgniter\Model;

class EventCategoryModel extends Model
{
    protected $table         = 'event_categories';
    protected $returnType    = 'array';
    protected $allowedFields = ['category_name', 'description'];
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;
}
