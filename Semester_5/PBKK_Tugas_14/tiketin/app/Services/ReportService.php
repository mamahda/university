<?php

namespace App\Services;

/** Laporan untuk admin (semua acara) dan organizer (acaranya saja). */
class ReportService
{
    public const TYPES = [
        'penjualan' => 'Penjualan harian',
        'acara'     => 'Penjualan per acara',
        'kehadiran' => 'Kehadiran per acara',
        'transaksi' => 'Daftar transaksi',
    ];

    public function __construct(private array $user, private string $from, private string $to)
    {
    }

    private function scope(string $alias = 'e'): string
    {
        return $this->user['role'] === 'organizer' ? " AND {$alias}.organizer_id = " . (int) $this->user['id'] : '';
    }

    /** @return array{title:string, columns:array, rows:array, totals:?array} */
    public function build(string $type): array
    {
        $db = db_connect();
        $p  = [$this->from . ' 00:00:00', $this->to . ' 23:59:59'];

        switch ($type) {
            case 'penjualan':
                $rows = $db->query(
                    "SELECT DATE(x.paid_at) AS tanggal, COUNT(*) AS pesanan, SUM(x.qty) AS tiket, SUM(x.total) AS pendapatan
                     FROM (SELECT p.paid_at, b.total_amount AS total,
                                  (SELECT SUM(bi.quantity) FROM booking_items bi WHERE bi.booking_id = b.id) AS qty
                           FROM payments p JOIN bookings b ON b.id = p.booking_id JOIN events e ON e.id = b.event_id
                           WHERE p.payment_status = 'Paid' AND p.paid_at BETWEEN ? AND ?" . $this->scope() . ') x
                     GROUP BY DATE(x.paid_at) ORDER BY tanggal',
                    $p
                )->getResultArray();
                $cols = ['tanggal' => 'Tanggal', 'pesanan' => 'Pesanan', 'tiket' => 'Tiket', 'pendapatan' => 'Pendapatan'];
                break;

            case 'acara':
                $rows = $db->query(
                    "SELECT e.event_name AS acara, e.event_date AS tanggal,
                            SUM(tc.quota) AS kuota, SUM(tc.sold_qty) AS terjual,
                            (SELECT COALESCE(SUM(b.total_amount),0) FROM bookings b WHERE b.event_id = e.id AND b.status = 'Paid') AS pendapatan
                     FROM events e LEFT JOIN ticket_categories tc ON tc.event_id = e.id AND tc.deleted_at IS NULL
                     WHERE e.deleted_at IS NULL AND e.event_date BETWEEN ? AND ?" . $this->scope() . '
                     GROUP BY e.id ORDER BY e.event_date',
                    [$this->from, $this->to]
                )->getResultArray();
                $cols = ['acara' => 'Acara', 'tanggal' => 'Tanggal', 'kuota' => 'Kuota', 'terjual' => 'Terjual', 'pendapatan' => 'Pendapatan'];
                break;

            case 'kehadiran':
                $rows = $db->query(
                    "SELECT e.event_name AS acara, e.event_date AS tanggal,
                            COUNT(t.id) AS tiket, COALESCE(SUM(t.status = 'Used'), 0) AS hadir
                     FROM events e JOIN bookings b ON b.event_id = e.id AND b.status = 'Paid'
                     JOIN booking_items bi ON bi.booking_id = b.id JOIN e_tickets t ON t.booking_item_id = bi.id AND t.status <> 'Cancelled'
                     WHERE e.deleted_at IS NULL AND e.event_date BETWEEN ? AND ?" . $this->scope() . '
                     GROUP BY e.id ORDER BY e.event_date',
                    [$this->from, $this->to]
                )->getResultArray();
                foreach ($rows as &$r) {
                    $r['persen'] = $r['tiket'] ? round($r['hadir'] / $r['tiket'] * 100, 1) . '%' : '—';
                }
                unset($r);
                $cols = ['acara' => 'Acara', 'tanggal' => 'Tanggal', 'tiket' => 'Tiket terbit', 'hadir' => 'Hadir', 'persen' => 'Kehadiran'];
                break;

            default: // transaksi
                $rows = $db->query(
                    "SELECT p.payment_reference AS referensi, b.booking_code AS booking, e.event_name AS acara,
                            p.payment_method AS metode, p.payment_status AS status, p.created_at AS dibuat, p.amount AS nominal
                     FROM payments p JOIN bookings b ON b.id = p.booking_id JOIN events e ON e.id = b.event_id
                     WHERE p.created_at BETWEEN ? AND ?" . $this->scope() . ' ORDER BY p.created_at DESC',
                    $p
                )->getResultArray();
                $cols = ['referensi' => 'Referensi', 'booking' => 'Booking', 'acara' => 'Acara', 'metode' => 'Metode', 'status' => 'Status', 'dibuat' => 'Dibuat', 'nominal' => 'Nominal'];
                $type = 'transaksi';
        }

        $totals = null;
        $sumCols = array_intersect(array_keys($cols), ['pesanan', 'tiket', 'pendapatan', 'kuota', 'terjual', 'hadir', 'nominal']);
        if ($rows && $sumCols) {
            $totals = [];
            foreach ($sumCols as $c) {
                $totals[$c] = array_sum(array_map('floatval', array_column($rows, $c)));
            }
        }

        return ['title' => self::TYPES[$type], 'columns' => $cols, 'rows' => $rows, 'totals' => $totals];
    }

    /** Format satu sel untuk tampilan/PDF. */
    public static function cell(string $col, $v): string
    {
        return match (true) {
            in_array($col, ['pendapatan', 'nominal'], true) => rupiah($v),
            $col === 'tanggal'                              => tgl($v),
            $col === 'dibuat'                               => tgl($v, true),
            is_numeric($v)                                  => number_format((float) $v, 0, ',', '.'),
            default                                         => (string) $v,
        };
    }
}
