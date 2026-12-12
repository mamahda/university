<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel events organizer_id,category_id,event_name,slug,description,poster,event_date,start_time,end_time,venue,address,city,status true extends Model
{
    protected $table         = '';
    protected $returnType    = 'array';
    protected $allowedFields = [''];
}
