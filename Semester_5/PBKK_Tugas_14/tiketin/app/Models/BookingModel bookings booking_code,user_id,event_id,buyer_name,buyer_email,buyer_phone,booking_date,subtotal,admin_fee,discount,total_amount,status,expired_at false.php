<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingModel bookings booking_code,user_id,event_id,buyer_name,buyer_email,buyer_phone,booking_date,subtotal,admin_fee,discount,total_amount,status,expired_at false extends Model
{
    protected $table         = '';
    protected $returnType    = 'array';
    protected $allowedFields = [''];
}
