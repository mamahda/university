<?php

namespace App\Controllers\Admin;

use App\Services\CheckinService;

class Checkin extends AdminBase
{
    public function index()
    {
        $events  = CheckinService::allowedEvents(me());
        // default: acara terdekat yang belum lewat, supaya petugas langsung siap di hari-H
        $upcoming = array_values(array_filter($events, static fn ($e) => $e['event_date'] >= date('Y-m-d')));
        $eventId  = (int) ($this->request->getGet('event') ?: ($upcoming[0]['id'] ?? end($events)['id'] ?? 0));
        foreach ($events as $e) {
            if ((int) $e['id'] === $eventId) {
                $current = $e;
            }
        }

        return view('admin/checkin', [
            'events'  => $events,
            'current' => $current ?? null,
            'recap'   => isset($current) ? CheckinService::recap($eventId) : null,
            'log'     => isset($current) ? $this->db->table('check_ins c')->select('c.*, t.ticket_code, t.attendee_name, u.name officer')
                ->join('e_tickets t', 't.id = c.e_ticket_id')->join('booking_items bi', 'bi.id = t.booking_item_id')
                ->join('bookings b', 'b.id = bi.booking_id')->join('users u', 'u.id = c.officer_id')
                ->where('b.event_id', $eventId)->orderBy('c.id', 'DESC')->limit(5)->get()->getResultArray() : [],
        ]);
    }

    /** JSON: dipanggil oleh pemindai (kamera atau ketik manual). */
    public function check()
    {
        $eventId = (int) $this->request->getPost('event_id');
        $r       = (new CheckinService())->validate((string) $this->request->getPost('token'), $eventId, me());
        if ($r['ok']) {
            log_activity('checkin', "Check-in {$r['ticket']['ticket_code']}");
        }
        $r['recap'] = CheckinService::recap($eventId);
        $r['csrf']  = csrf_hash();
        if (isset($r['ticket'])) {
            $r['ticket'] = array_intersect_key($r['ticket'], array_flip(['ticket_code', 'attendee_name', 'ticket_name', 'booking_code', 'event_name']));
        }

        return $this->response->setJSON($r);
    }
}
