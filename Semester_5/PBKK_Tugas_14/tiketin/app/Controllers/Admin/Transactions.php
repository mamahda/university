<?php

namespace App\Controllers\Admin;

use App\Services\BookingService;
use App\Services\PaymentService;

class Transactions extends AdminBase
{
    public function bookings()
    {
        (new BookingService())->expireStale();
        $status = $this->request->getGet('status');
        $event  = (int) $this->request->getGet('event');
        $q      = trim((string) $this->request->getGet('q'));
        $b      = $this->scope($this->db->table('bookings b')
            ->select('b.*, e.event_name, (SELECT SUM(quantity) FROM booking_items WHERE booking_id = b.id) qty')
            ->join('events e', 'e.id = b.event_id'))->orderBy('b.booking_date', 'DESC');
        if (in_array($status, ['Pending', 'Paid', 'Expired', 'Cancelled'], true)) {
            $b->where('b.status', $status);
        }
        if ($event) {
            $b->where('b.event_id', $event);
        }
        if ($q !== '') {
            $b->groupStart()->like('b.booking_code', $q)->orLike('b.buyer_name', $q)->orLike('b.buyer_email', $q)->groupEnd();
        }

        return view('admin/bookings', ['rows' => $b->limit(200)->get()->getResultArray(), 'status' => $status, 'event' => $event, 'q' => $q, 'events' => $this->eventOptions()]);
    }

    public function booking(string $code)
    {
        $b = $this->scope($this->db->table('bookings b')->select('b.*, e.event_name, e.event_date, e.venue, u.email AS account')
            ->join('events e', 'e.id = b.event_id')->join('users u', 'u.id = b.user_id')
            ->where('b.booking_code', $code))->get()->getRowArray() ?? $this->notFound();

        return view('admin/booking', [
            'b'        => $b,
            'items'    => $this->db->table('booking_items bi')->select('bi.*, tc.ticket_name')->join('ticket_categories tc', 'tc.id = bi.ticket_category_id')->where('bi.booking_id', $b['id'])->get()->getResultArray(),
            'payments' => $this->db->table('payments')->where('booking_id', $b['id'])->orderBy('id')->get()->getResultArray(),
            'tickets'  => $this->db->table('e_tickets t')->select('t.*, tc.ticket_name')->join('booking_items bi', 'bi.id = t.booking_item_id')
                ->join('ticket_categories tc', 'tc.id = bi.ticket_category_id')->where('bi.booking_id', $b['id'])->get()->getResultArray(),
            'methods'  => PaymentService::METHODS,
        ]);
    }

    public function payments()
    {
        $status = $this->request->getGet('status');
        $b      = $this->scope($this->db->table('payments p')->select('p.*, b.booking_code, b.buyer_name, e.event_name')
            ->join('bookings b', 'b.id = p.booking_id')->join('events e', 'e.id = b.event_id'))->orderBy('p.created_at', 'DESC');
        if (in_array($status, ['Pending', 'Paid', 'Failed', 'Expired'], true)) {
            $b->where('p.payment_status', $status);
        }
        $logs = $this->db->table('payment_logs')->orderBy('id', 'DESC')->limit(8)->get()->getResultArray();

        return view('admin/payments', ['rows' => $b->limit(200)->get()->getResultArray(), 'status' => $status, 'methods' => PaymentService::METHODS, 'logs' => $logs]);
    }

    /** Konfirmasi manual oleh admin (mis. transfer yang terlambat dikirim gateway). Jalurnya sama dengan callback. */
    public function confirm(int $id)
    {
        $result = (new PaymentService())->markPaid($id);
        log_activity('payment.confirm', "Konfirmasi manual pembayaran #{$id}: {$result}");

        return redirect()->back()->with(str_starts_with($result, 'lunas') ? 'success' : 'error', 'Konfirmasi: ' . $result . '.');
    }

    public function tickets()
    {
        $event = (int) $this->request->getGet('event');
        $q     = trim((string) $this->request->getGet('q'));
        $b     = $this->scope($this->db->table('e_tickets t')
            ->select('t.*, tc.ticket_name, b.booking_code, e.event_name')
            ->join('booking_items bi', 'bi.id = t.booking_item_id')->join('ticket_categories tc', 'tc.id = bi.ticket_category_id')
            ->join('bookings b', 'b.id = bi.booking_id')->join('events e', 'e.id = b.event_id'))->orderBy('t.issued_at', 'DESC');
        if ($event) {
            $b->where('e.id', $event);
        }
        if ($q !== '') {
            $b->groupStart()->like('t.ticket_code', $q)->orLike('t.attendee_name', $q)->groupEnd();
        }

        return view('admin/etickets', ['rows' => $b->limit(300)->get()->getResultArray(), 'event' => $event, 'q' => $q, 'events' => $this->eventOptions()]);
    }

    public function cancelTicket(int $id)
    {
        $t = $this->scope($this->db->table('e_tickets t')->select('t.*')
            ->join('booking_items bi', 'bi.id = t.booking_item_id')->join('bookings b', 'b.id = bi.booking_id')->join('events e', 'e.id = b.event_id')
            ->where('t.id', $id))->get()->getRowArray() ?? $this->notFound();
        if ($t['status'] !== 'Valid') {
            return redirect()->back()->with('error', 'Hanya tiket yang belum dipakai yang bisa dibatalkan.');
        }
        $this->db->table('e_tickets')->where('id', $id)->update(['status' => 'Cancelled']);
        log_activity('ticket.cancel', "Batalkan tiket {$t['ticket_code']}");

        return redirect()->back()->with('success', "Tiket {$t['ticket_code']} dibatalkan.");
    }
}
