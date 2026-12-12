<?php

use App\Services\BookingService;
use App\Services\CheckinService;
use App\Services\PaymentService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/** Alur utama di database tiketin_test: reservasi stok, kedaluwarsa, callback, check-in. */
final class FlowTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';

    private int $user;
    private int $officer;
    private int $event;
    private int $tc;

    protected function setUp(): void
    {
        parent::setUp();
        helper('tiketin');
        $db = $this->db;
        $db->table('settings')->insertBatch([['key' => 'admin_fee', 'value' => '5000'], ['key' => 'booking_timeout', 'value' => '15']]);
        foreach (['admin', 'organizer', 'officer', 'customer'] as $r) {
            $db->table('roles')->insert(['role_name' => $r]);
        }
        $mk = function (int $role, string $email) use ($db) {
            $db->table('users')->insert(['role_id' => $role, 'name' => 'Uji ' . $role, 'email' => $email, 'password' => 'x', 'status' => 'active']);

            return (int) $db->insertID();
        };
        $org           = $mk(2, 'org@t.test');
        $this->officer = $mk(3, 'off@t.test');
        $this->user    = $mk(4, 'cus@t.test');
        $db->table('event_categories')->insert(['category_name' => 'Konser']);
        $db->table('events')->insert(['organizer_id' => $org, 'category_id' => 1, 'event_name' => 'Uji', 'slug' => 'uji',
            'event_date' => date('Y-m-d', strtotime('+7 days')), 'start_time' => '19:00', 'venue' => 'Aula', 'status' => 'published']);
        $this->event = (int) $db->insertID();
        $db->table('ticket_categories')->insert(['event_id' => $this->event, 'ticket_name' => 'Reguler', 'price' => 100000, 'quota' => 3, 'max_per_order' => 3, 'status' => 'active']);
        $this->tc = (int) $db->insertID();
        $db->table('event_officers')->insert(['event_id' => $this->event, 'officer_id' => $this->officer]);
    }

    private function book(int $qty): string
    {
        return (new BookingService())->create($this->user, $this->event, [$this->tc => $qty], ['name' => 'Rina', 'email' => 'cus@t.test', 'phone' => '0812']);
    }

    private function tc(): array
    {
        return $this->db->table('ticket_categories')->where('id', $this->tc)->get()->getRowArray();
    }

    private function sendCallback(array $p, ?string $sig = null): array
    {
        $raw = json_encode($p);

        return (new PaymentService())->handleCallback($raw, $sig ?? PaymentService::sign($raw));
    }

    public function testBookingReservesStockAndRejectsOverselling(): void
    {
        $this->book(2);
        $this->assertSame('2', $this->tc()['reserved_qty']);
        $this->expectExceptionMessage('sisa 1 tiket');
        $this->book(2);
    }

    public function testBookingTotalIncludesFee(): void
    {
        $b = $this->db->table('bookings')->where('booking_code', $this->book(2))->get()->getRowArray();
        $this->assertSame(205000.0, (float) $b['total_amount']);
    }

    public function testExpiredBookingReleasesStockOnce(): void
    {
        $code = $this->book(3);
        $this->db->table('bookings')->where('booking_code', $code)->update(['expired_at' => date('Y-m-d H:i:s', time() - 60)]);
        $svc = new BookingService();
        $this->assertSame(1, $svc->expireStale());
        $this->assertSame(0, $svc->expireStale());
        $this->assertSame('0', $this->tc()['reserved_qty']);
        $this->seeInDatabase('bookings', ['booking_code' => $code, 'status' => 'Expired']);
    }

    public function testPaidCallbackIssuesTicketsOnceAndIsIdempotent(): void
    {
        $code = $this->book(2);
        $b    = $this->db->table('bookings')->where('booking_code', $code)->get()->getRowArray();
        $p    = (new PaymentService())->create($b, 'qris');
        $body = ['gateway_event_id' => 'EV-1', 'payment_reference' => $p['payment_reference'], 'status' => 'paid', 'amount' => (float) $p['amount']];

        $this->assertSame(200, $this->sendCallback($body)[0]);
        $this->assertSame([200, 'duplikat, diabaikan'], $this->sendCallback($body));
        $this->assertSame([200, 'sudah final'], $this->sendCallback(['gateway_event_id' => 'EV-2'] + $body));
        $this->assertSame(2, $this->db->table('e_tickets')->countAllResults());
        $this->assertSame(['0', '2'], [$this->tc()['reserved_qty'], $this->tc()['sold_qty']]);
    }

    public function testCallbackRejectsBadSignatureAndWrongAmount(): void
    {
        $b    = $this->db->table('bookings')->where('booking_code', $this->book(1))->get()->getRowArray();
        $p    = (new PaymentService())->create($b, 'va_bca');
        $body = ['gateway_event_id' => 'EV-3', 'payment_reference' => $p['payment_reference'], 'status' => 'paid', 'amount' => (float) $p['amount']];

        $this->assertSame(401, $this->sendCallback($body, 'palsu')[0]);
        $this->seeInDatabase('payment_logs', ['gateway_event_id' => 'EV-3', 'signature_valid' => 0]);
        $this->assertSame(422, $this->sendCallback(['gateway_event_id' => 'EV-4', 'amount' => 1] + $body)[0]);
        $this->seeInDatabase('payments', ['id' => $p['id'], 'payment_status' => 'Pending']);
    }

    public function testCheckinOnlyOnceAndRejectsForgery(): void
    {
        $b = $this->db->table('bookings')->where('booking_code', $this->book(1))->get()->getRowArray();
        (new PaymentService())->markPaid((int) (new PaymentService())->create($b, 'qris')['id']);
        $token   = $this->db->table('e_tickets')->get()->getRow('qr_token');
        $officer = ['id' => $this->officer, 'role' => 'officer'];
        $svc     = new CheckinService();

        $this->assertSame('Success', $svc->validate($token, $this->event, $officer)['code']);
        $this->assertSame('AlreadyUsed', $svc->validate($token, $this->event, $officer)['code']);
        $this->assertSame('Unknown', $svc->validate('bukan-token', $this->event, $officer)['code']);
        $this->assertSame(['issued' => 1, 'used' => 1], CheckinService::recap($this->event));
    }
}
