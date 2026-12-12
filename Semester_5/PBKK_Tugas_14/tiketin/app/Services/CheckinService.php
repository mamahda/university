<?php

namespace App\Services;

/**
 * Validasi QR di pintu masuk. Token dicek di server; perubahan Valid -> Used dilakukan dengan
 * UPDATE bersyarat sehingga dua petugas yang memindai bersamaan tidak sama-sama lolos.
 */
class CheckinService
{
    /** Event yang boleh divalidasi user ini: officer = yang ditugaskan, organizer = miliknya, admin = semua. */
    public static function allowedEvents(array $user): array
    {
        $b = db_connect()->table('events e')->select('e.id, e.event_name, e.event_date, e.venue')
            ->where('e.deleted_at', null)->whereIn('e.status', ['published', 'archived'])->orderBy('e.event_date');
        if ($user['role'] === 'officer') {
            $b->join('event_officers eo', 'eo.event_id = e.id')->where('eo.officer_id', $user['id']);
        } elseif ($user['role'] === 'organizer') {
            $b->where('e.organizer_id', $user['id']);
        }

        return $b->get()->getResultArray();
    }

    /** @return array{ok:bool, code:string, message:string, ticket?:array} */
    public function validate(string $input, int $eventId, array $officer): array
    {
        $db    = db_connect();
        $input = trim($input);
        if (! in_array($eventId, array_map('intval', array_column(self::allowedEvents($officer), 'id')), true)) {
            return ['ok' => false, 'code' => 'Forbidden', 'message' => 'Anda tidak ditugaskan di acara ini.'];
        }

        // QR berisi qr_token; kode tiket boleh diketik manual bila QR rusak.
        $t = $db->table('e_tickets t')
            ->select('t.*, bi.booking_id, b.event_id, b.status AS booking_status, b.booking_code, tc.ticket_name, e.event_name')
            ->join('booking_items bi', 'bi.id = t.booking_item_id')
            ->join('bookings b', 'b.id = bi.booking_id')
            ->join('ticket_categories tc', 'tc.id = bi.ticket_category_id')
            ->join('events e', 'e.id = b.event_id')
            ->groupStart()->where('t.qr_token', $input)->orWhere('t.ticket_code', strtoupper($input))->groupEnd()
            ->get()->getRowArray();

        $fail = static function (string $code, string $msg, ?array $t = null) use ($db, $officer) {
            if ($t) {
                $db->table('check_ins')->insert(['e_ticket_id' => $t['id'], 'officer_id' => $officer['id'], 'checkin_time' => date('Y-m-d H:i:s'), 'status' => $code]);
            }

            return ['ok' => false, 'code' => $code, 'message' => $msg, 'ticket' => $t];
        };

        if (! $t) {
            return $fail('Unknown', 'QR tidak dikenal. Tiket ini tidak diterbitkan TIKETIN.');
        }
        if ((int) $t['event_id'] !== $eventId) {
            return $fail('WrongEvent', "Tiket ini untuk acara lain: {$t['event_name']}.", $t);
        }
        if ($t['booking_status'] !== 'Paid') {
            return $fail('Unpaid', 'Pesanan tiket ini belum lunas.', $t);
        }
        if ($t['status'] === 'Cancelled') {
            return $fail('Cancelled', 'Tiket ini sudah dibatalkan.', $t);
        }

        $db->query("UPDATE e_tickets SET status = 'Used' WHERE id = ? AND status = 'Valid'", [$t['id']]);
        if ($db->affectedRows() !== 1) {
            $first = $db->table('check_ins')->where(['e_ticket_id' => $t['id'], 'status' => 'Success'])->get()->getRowArray();

            return $fail('AlreadyUsed', 'Tiket sudah dipakai masuk' . ($first ? ' pukul ' . date('H:i', strtotime($first['checkin_time'])) . ', ' . tgl($first['checkin_time']) : '') . '.', $t);
        }

        $db->table('check_ins')->insert(['e_ticket_id' => $t['id'], 'officer_id' => $officer['id'], 'checkin_time' => date('Y-m-d H:i:s'), 'status' => 'Success']);
        $t['status'] = 'Used';

        return ['ok' => true, 'code' => 'Success', 'message' => "Silakan masuk: {$t['attendee_name']} ({$t['ticket_name']}).", 'ticket' => $t];
    }

    /** Rekap kehadiran per acara: tiket terbit vs sudah masuk. */
    public static function recap(int $eventId): array
    {
        $r = db_connect()->query(
            "SELECT COUNT(*) AS issued, SUM(t.status = 'Used') AS used FROM e_tickets t
             JOIN booking_items bi ON bi.id = t.booking_item_id JOIN bookings b ON b.id = bi.booking_id
             WHERE b.event_id = ? AND t.status <> 'Cancelled'",
            [$eventId]
        )->getRowArray();

        return ['issued' => (int) $r['issued'], 'used' => (int) $r['used']];
    }
}
