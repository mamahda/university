<?php

namespace App\Models;

use CodeIgniter\Model;

class TicketCategoryModel extends Model
{
    protected $table         = 'ticket_categories';
    protected $returnType    = 'array';
    protected $allowedFields = ['event_id', 'ticket_name', 'price', 'quota', 'max_per_order', 'sale_start', 'sale_end', 'status'];
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;
}
