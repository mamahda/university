<?php

namespace App\Services;

use RuntimeException;

/**
 * Pembayaran lewat payment gateway (sandbox). Callback gateway diverifikasi dengan HMAC-SHA256,
 * idempoten lewat payment_logs.gateway_event_id (UNIQUE), nominal dicek, dan hanya Pending -> Paid.
 */
class PaymentService
{
    public const METHODS = [
        'va_bca'     => 'Virtual Account BCA',
        'va_mandiri' => 'Virtual Account Mandiri',
        'qris'       => 'QRIS',
        'ewallet'    => 'E-wallet (OVO/GoPay/DANA)',
    ];

    private $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    public static function secret(): string
    {
        return (string) (env('TIKETIN_WEBHOOK_SECRET') ?: 'sandbox-secret');
    }

    public static function sign(string $raw): string
    {
        return hash_hmac('sha256', $raw, self::secret());
    }

    /** Buat percobaan bayar untuk booking Pending. Percobaan lama yang masih Pending ditandai gagal. */
    public function create(array $booking, string $method): array
    {
        if (! isset(self::METHODS[$method])) {
            throw new RuntimeException('Metode pembayaran tidak dikenal.');
        }
        if ($booking['status'] !== 'Pending' || strtotime($booking['expired_at']) < time()) {
            throw new RuntimeException('Booking ini sudah tidak bisa dibayar.');
        }
        $this->db->table('payments')->where(['booking_id' => $booking['id'], 'payment_status' => 'Pending'])->update(['payment_status' => 'Failed']);

        $prefix = ['va_bca' => '39012', 'va_mandiri' => '88908', 'qris' => 'QRIS-', 'ewallet' => 'EW-'][$method];
        $row    = [
            'booking_id'        => $booking['id'],
            'payment_reference' => 'PAY-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4))),
            'payment_method'    => $method,
            'payment_code'      => $prefix . preg_replace('/\D/', '', (string) ($booking['buyer_phone'] ?: random_int(10_000_000, 99_999_999))),
            'amount'            => $booking['total_amount'],
            'payment_status'    => 'Pending',
            'created_at'        => date('Y-m-d H:i:s'),
        ];
        $this->db->table('payments')->insert($row);

        return $row + ['id' => $this->db->insertID()];
    }

    /**
     * Proses callback gateway. Mengembalikan [kode HTTP, pesan].
     * 200 diproses/duplikat/status final, 401 signature salah, 404 referensi tidak ada, 422 nominal tidak cocok.
     */
    public function handleCallback(string $raw, ?string $signature): array
    {
        $data    = json_decode($raw, true) ?: [];
        $eventId = (string) ($data['gateway_event_id'] ?? '');
        $valid   = $signature !== null && hash_equals(self::sign($raw), $signature);
        $payment = isset($data['payment_reference'])
            ? $this->db->table('payments')->where('payment_reference', $data['payment_reference'])->get()->getRowArray()
            : null;

        if ($eventId === '') {
            return [422, 'gateway_event_id wajib'];
        }
        // Event yang sama dari gateway hanya diproses sekali.
        if ($this->db->table('payment_logs')->where('gateway_event_id', $eventId)->countAllResults() > 0) {
            return [200, 'duplikat, diabaikan'];
        }
        // ignore: callback kembar yang lolos cek di atas secara bersamaan tidak memicu error unique key
        $log = static fn (string $result) => db_connect()->table('payment_logs')->ignore(true)->insert([
            'payment_id' => $payment['id'] ?? null, 'gateway_event_id' => $eventId, 'payload' => $raw,
            'signature_valid' => $valid ? 1 : 0, 'result' => $result, 'processed_at' => date('Y-m-d H:i:s'),
        ]);

        if (! $valid) {
            $log('signature_invalid');

            return [401, 'signature tidak valid'];
        }
        if (! $payment) {
            $log('not_found');

            return [404, 'referensi pembayaran tidak ditemukan'];
        }
        if ((float) ($data['amount'] ?? -1) !== (float) $payment['amount']) {
            $log('amount_mismatch');

            return [422, 'nominal tidak cocok'];
        }

        $status = strtolower((string) ($data['status'] ?? ''));
        if ($status !== 'paid') {
            if ($payment['payment_status'] === 'Pending') {
                $this->db->table('payments')->where('id', $payment['id'])->update(['payment_status' => 'Failed']);
            }
            $log('failed');

            return [200, 'pembayaran gagal dicatat'];
        }

        $result = $this->markPaid((int) $payment['id']);
        $log($result);

        return [200, $result];
    }

    /** Pending -> Paid, reserved -> sold, terbitkan e-ticket. Aman dipanggil berkali-kali. */
    public function markPaid(int $paymentId): string
    {
        $this->db->transBegin();
        $p = $this->db->query('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$paymentId])->getRowArray();
        $b = $p ? $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$p['booking_id']])->getRowArray() : null;

        if (! $p || $p['payment_status'] !== 'Pending' || $b['status'] !== 'Pending') {
            $this->db->transRollback();

            return 'sudah final';
        }
        if (strtotime($b['expired_at']) < time()) {
            $this->db->transRollback();
            (new BookingService())->release((int) $b['id'], 'Expired');

            return 'booking kedaluwarsa';
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('payments')->where('id', $paymentId)->update(['payment_status' => 'Paid', 'paid_at' => $now]);
        $this->db->table('bookings')->where('id', $b['id'])->update(['status' => 'Paid', 'updated_at' => $now]);

        foreach ($this->db->table('booking_items')->where('booking_id', $b['id'])->get()->getResultArray() as $it) {
            $this->db->query(
                'UPDATE ticket_categories SET reserved_qty = GREATEST(reserved_qty - ?, 0), sold_qty = sold_qty + ? WHERE id = ?',
                [$it['quantity'], $it['quantity'], $it['ticket_category_id']]
            );
            foreach (json_decode($it['attendees'] ?? '[]', true) ?: array_fill(0, (int) $it['quantity'], $b['buyer_name']) as $name) {
                $this->db->table('e_tickets')->insert([
                    'booking_item_id' => $it['id'],
                    'ticket_code'     => 'TKT-' . strtoupper(bin2hex(random_bytes(4))),
                    'attendee_name'   => $name,
                    'attendee_email'  => $b['buyer_email'],
                    'qr_token'        => bin2hex(random_bytes(24)),
                    'status'          => 'Valid',
                    'issued_at'       => $now,
                ]);
            }
        }
        $this->db->transCommit();
        log_activity('payment.paid', "Pembayaran {$p['payment_reference']} lunas, tiket {$b['booking_code']} terbit", (int) $b['user_id']);

        return 'lunas, tiket terbit';
    }
}
