<?php

namespace App\Controllers\Admin;

use App\Services\BookingService;
use App\Services\CheckinService;

class Dashboard extends AdminBase
{
    public function index()
    {
        (new BookingService())->expireStale();

        if (me('role') === 'officer') {
            $events = CheckinService::allowedEvents(me());
            foreach ($events as &$e) {
                $e += CheckinService::recap((int) $e['id']);
            }

            return view('admin/dashboard_officer', ['events' => $events]);
        }

        $scope = $this->isOrganizer() ? ' AND e.organizer_id = ' . (int) me('id') : '';
        $from  = date('Y-m-d', strtotime('-13 days'));

        // Penjualan harian 14 hari terakhir (dari pembayaran lunas)
        $daily = [];
        foreach ($this->db->query(
            "SELECT DATE(p.paid_at) d, COUNT(*) orders, SUM(b.total_amount) revenue,
                    SUM((SELECT SUM(quantity) FROM booking_items WHERE booking_id = b.id)) tickets
             FROM payments p JOIN bookings b ON b.id = p.booking_id JOIN events e ON e.id = b.event_id
             WHERE p.payment_status = 'Paid' AND p.paid_at >= ?{$scope} GROUP BY DATE(p.paid_at)",
            [$from . ' 00:00:00']
        )->getResultArray() as $r) {
            $daily[$r['d']] = $r;
        }
        $series = ['labels' => [], 'revenue' => [], 'tickets' => [], 'orders' => []];
        for ($i = 13; $i >= 0; $i--) {
            $d                    = date('Y-m-d', strtotime("-{$i} days"));
            $series['labels'][]   = date('j/n', strtotime($d));
            $series['revenue'][]  = (float) ($daily[$d]['revenue'] ?? 0);
            $series['tickets'][]  = (int) ($daily[$d]['tickets'] ?? 0);
            $series['orders'][]   = (int) ($daily[$d]['orders'] ?? 0);
        }

        $pending = $this->db->query(
            "SELECT COUNT(*) n, COALESCE(SUM(b.total_amount),0) amount FROM bookings b JOIN events e ON e.id = b.event_id WHERE b.status = 'Pending'{$scope}"
        )->getRowArray();
        $checkins = (int) $this->db->query(
            "SELECT COUNT(*) n FROM check_ins c JOIN e_tickets t ON t.id = c.e_ticket_id JOIN booking_items bi ON bi.id = t.booking_item_id
             JOIN bookings b ON b.id = bi.booking_id JOIN events e ON e.id = b.event_id
             WHERE c.status = 'Success' AND DATE(c.checkin_time) = CURDATE(){$scope}"
        )->getRow('n');

        // Kuota per kategori untuk acara mendatang: elemen khas TIKETIN (terjual | ditahan | sisa)
        $quota = $this->db->query(
            "SELECT e.id, e.event_name, e.event_date, tc.ticket_name, tc.quota, tc.sold_qty, tc.reserved_qty
             FROM events e JOIN ticket_categories tc ON tc.event_id = e.id AND tc.deleted_at IS NULL AND tc.status = 'active'
             WHERE e.deleted_at IS NULL AND e.status = 'published' AND e.event_date >= CURDATE(){$scope}
             ORDER BY e.event_date, tc.price DESC"
        )->getResultArray();
        $byEvent = [];
        foreach ($quota as $q) {
            $byEvent[$q['id']]['name']      = $q['event_name'];
            $byEvent[$q['id']]['date']      = $q['event_date'];
            $byEvent[$q['id']]['tickets'][] = $q;
        }

        // Temuan: kategori dengan sisa paling sedikit (relatif)
        $finding = null;
        foreach ($quota as $q) {
            $left = $q['quota'] - $q['sold_qty'] - $q['reserved_qty'];
            if ($q['quota'] > 0 && ($finding === null || $left / $q['quota'] < $finding['ratio'])) {
                $finding = ['ratio' => $left / $q['quota'], 'left' => $left, 'q' => $q];
            }
        }

        $recent = $this->scope($this->db->table('bookings b')->select('b.booking_code, b.buyer_name, b.total_amount, b.status, b.booking_date, e.event_name')
            ->join('events e', 'e.id = b.event_id'))->orderBy('b.booking_date', 'DESC')->limit(6)->get()->getResultArray();

        return view('admin/dashboard', compact('series', 'pending', 'checkins', 'byEvent', 'finding', 'recent'));
    }
}
