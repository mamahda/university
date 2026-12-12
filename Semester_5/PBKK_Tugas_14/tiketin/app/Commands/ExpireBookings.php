<?php

namespace App\Commands;

use App\Services\BookingService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/** Jalankan tiap menit lewat cron: * * * * * php spark tiketin:expire */
class ExpireBookings extends BaseCommand
{
    protected $group       = 'TIKETIN';
    protected $name        = 'tiketin:expire';
    protected $description = 'Kedaluwarsakan booking Pending yang lewat batas bayar dan lepas stoknya.';

    public function run(array $params)
    {
        helper('tiketin');
        CLI::write((new BookingService())->expireStale() . ' booking dikedaluwarsakan.');
    }
}
