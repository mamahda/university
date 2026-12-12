<?php

use App\Services\BookingService;
use App\Services\PaymentService;
use CodeIgniter\Test\CIUnitTestCase;

/** Aturan bisnis yang tidak butuh database. */
final class TiketinUnitTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper('tiketin');
    }

    public function testStockIsQuotaMinusReservedMinusSold(): void
    {
        $this->assertSame(7, stock_left(['quota' => 20, 'reserved_qty' => 3, 'sold_qty' => 10]));
        $this->assertSame(0, stock_left(['quota' => 5, 'reserved_qty' => 3, 'sold_qty' => 4]), 'stok tidak pernah negatif');
    }

    public function testTotalsAddFeeOncePerOrder(): void
    {
        $t = BookingService::totals([['price' => 150000, 'qty' => 2], ['price' => 350000, 'qty' => 1]], 5000);
        $this->assertSame(650000.0, $t['subtotal']);
        $this->assertSame(655000.0, $t['total']);
        $this->assertSame(0, BookingService::totals([], 5000)['admin_fee'], 'tanpa tiket tanpa biaya');
    }

    public function testSaleBlockReasons(): void
    {
        $tc  = ['status' => 'active', 'sale_start' => null, 'sale_end' => null, 'quota' => 10, 'reserved_qty' => 0, 'sold_qty' => 0];
        $now = strtotime('2026-12-08 12:00:00');
        $this->assertNull(BookingService::saleBlock($tc, $now));
        $this->assertSame('Habis', BookingService::saleBlock(['sold_qty' => 10] + $tc, $now));
        $this->assertSame('Tidak dijual', BookingService::saleBlock(['status' => 'inactive'] + $tc, $now));
        $this->assertSame('Penjualan ditutup', BookingService::saleBlock(['sale_end' => '2026-12-01 00:00:00'] + $tc, $now));
        $this->assertStringStartsWith('Dijual mulai', BookingService::saleBlock(['sale_start' => '2026-12-20 09:00:00'] + $tc, $now));
    }

    public function testSignatureIsHmacOfBody(): void
    {
        $body = '{"a":1}';
        $this->assertSame(hash_hmac('sha256', $body, PaymentService::secret()), PaymentService::sign($body));
        $this->assertNotSame(PaymentService::sign($body), PaymentService::sign('{"a":2}'));
    }
}
