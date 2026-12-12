<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table         = 'payments';
    protected $returnType    = 'array';
    protected $allowedFields = ['booking_id', 'payment_reference', 'payment_method', 'payment_code', 'amount', 'payment_status', 'paid_at', 'created_at'];
}
