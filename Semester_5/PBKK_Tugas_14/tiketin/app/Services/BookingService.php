<?php

namespace App\Services;

use RuntimeException;

/**
 * Pemesanan: reservasi stok dengan row lock (SELECT ... FOR UPDATE) agar tidak oversell,
 * kedaluwarsa otomatis, dan pembatalan yang mengembalikan stok tepat satu kali.
 */
class BookingService
{
    private $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /** Total = subtotal + biaya admin - diskon. Dipisah agar bisa diuji tanpa database. */
    public static function totals(array $lines, float $adminFee, float $discount = 0): array
    {
        $subtotal = 0.0;
        foreach ($lines as $l) {
            $subtotal += $l['price'] * $l['qty'];
        }
        $fee = $subtotal > 0 ? $adminFee : 0;

        return ['subtotal' => $subtotal, 'admin_fee' => $fee, 'discount' => $discount, 'total' => max(0, $subtotal + $fee - $discount)];
    }

    /** Alasan tiket tidak bisa dibeli saat ini, atau null bila bisa. */
    public static function saleBlock(array $tc, ?int $now = null): ?string
    {
        $now ??= time();
        if ($tc['status'] !== 'active') {
            return 'Tidak dijual';
        }
        if ($tc['sale_start'] && strtotime($tc['sale_start']) > $now) {
            return 'Dijual mulai ' . tgl($tc['sale_start'], true);
        }
        if ($tc['sale_end'] && strtotime($tc['sale_end']) < $now) {
            return 'Penjualan ditutup';
        }
        if (stock_left($tc) <= 0) {
            return 'Habis';
        }

        return null;
    }

    /**
     * @param array<int,int>    $qtys      ticket_category_id => jumlah
     * @param array<int,array>  $attendees ticket_category_id => [nama peserta...]
     */
    public function create(int $userId, int $eventId, array $qtys, array $buyer, array $attendees = []): string
    {
        $qtys = array_filter(array_map('intval', $qtys), static fn ($q) => $q > 0);
        if (! $qtys) {
            throw new RuntimeException('Pilih minimal satu tiket.');
        }

        $event = $this->db->table('events')->where(['id' => $eventId, 'status' => 'published', 'deleted_at' => null])->get()->getRowArray();
        if (! $event || $event['event_date'] < date('Y-m-d')) {
            throw new RuntimeException('Acara ini tidak sedang dijual.');
        }

        $this->db->transBegin();

        try {
            $lines = [];
            ksort($qtys); // urutan kunci tetap, mencegah deadlock antar transaksi

            foreach ($qtys as $tcId => $qty) {
                $tc = $this->db->query(
                    'SELECT * FROM ticket_categories WHERE id = ? AND event_id = ? AND deleted_at IS NULL FOR UPDATE',
                    [$tcId, $eventId]
                )->getRowArray();
                if (! $tc) {
                    throw new RuntimeException('Kategori tiket tidak ditemukan.');
                }
                if ($block = self::saleBlock($tc)) {
                    throw new RuntimeException("{$tc['ticket_name']}: {$block}.");
                }
                if ($qty > (int) $tc['max_per_order']) {
                    throw new RuntimeException("{$tc['ticket_name']}: maksimal {$tc['max_per_order']} tiket per pesanan.");
                }
                if ($qty > stock_left($tc)) {
                    throw new RuntimeException("{$tc['ticket_name']}: sisa " . stock_left($tc) . ' tiket.');
                }
                $this->db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty + ? WHERE id = ?', [$qty, $tcId]);

                $names = array_values(array_filter(array_map('trim', (array) ($attendees[$tcId] ?? []))));
                $names = array_slice(array_pad($names, $qty, $buyer['name']), 0, $qty);
                $lines[] = ['tc' => $tc, 'qty' => $qty, 'price' => (float) $tc['price'], 'names' => $names];
            }

            $t    = self::totals($lines, (float) setting('admin_fee', 5000));
            $code = 'TKN-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $this->db->table('bookings')->insert([
                'booking_code' => $code, 'user_id' => $userId, 'event_id' => $eventId,
                'buyer_name' => $buyer['name'], 'buyer_email' => $buyer['email'], 'buyer_phone' => $buyer['phone'] ?? null,
                'booking_date' => date('Y-m-d H:i:s'), 'subtotal' => $t['subtotal'], 'admin_fee' => $t['admin_fee'],
                'discount' => $t['discount'], 'total_amount' => $t['total'], 'status' => 'Pending',
                'expired_at' => date('Y-m-d H:i:s', time() + 60 * (int) setting('booking_timeout', 15)),
                'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $bookingId = $this->db->insertID();

            foreach ($lines as $l) {
                $this->db->table('booking_items')->insert([
                    'booking_id' => $bookingId, 'ticket_category_id' => $l['tc']['id'], 'quantity' => $l['qty'],
                    'unit_price' => $l['price'], 'subtotal' => $l['price'] * $l['qty'], 'attendees' => json_encode($l['names']),
                ]);
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        log_activity('booking.create', "Booking {$code} untuk {$event['event_name']}", $userId);

        return $code;
    }

    /** Pending -> Expired/Cancelled dan lepas stok yang direservasi. True bila status benar-benar berubah. */
    public function release(int $bookingId, string $to): bool
    {
        $this->db->transBegin();
        $b = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$bookingId])->getRowArray();
        if (! $b || $b['status'] !== 'Pending') {
            $this->db->transRollback();

            return false;
        }
        foreach ($this->db->table('booking_items')->where('booking_id', $bookingId)->get()->getResultArray() as $it) {
            $this->db->query('UPDATE ticket_categories SET reserved_qty = GREATEST(reserved_qty - ?, 0) WHERE id = ?', [$it['quantity'], $it['ticket_category_id']]);
        }
        $this->db->table('bookings')->where('id', $bookingId)->update(['status' => $to, 'updated_at' => date('Y-m-d H:i:s')]);
        $this->db->table('payments')->where(['booking_id' => $bookingId, 'payment_status' => 'Pending'])->update(['payment_status' => $to === 'Expired' ? 'Expired' : 'Failed']);
        $this->db->transCommit();

        return true;
    }

    /** Kedaluwarsakan semua booking Pending yang lewat batas bayar. Dipanggil di halaman terkait dan oleh `php spark tiketin:expire`. */
    public function expireStale(): int
    {
        $ids = array_column($this->db->table('bookings')->select('id')->where('status', 'Pending')
            ->where('expired_at <', date('Y-m-d H:i:s'))->get()->getResultArray(), 'id');
        $n = 0;
        foreach ($ids as $id) {
            $n += $this->release((int) $id, 'Expired') ? 1 : 0;
        }

        return $n;
    }
}
