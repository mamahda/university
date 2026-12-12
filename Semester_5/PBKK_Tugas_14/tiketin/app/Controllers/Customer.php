<?php

namespace App\Controllers;

use App\Services\BookingService;
use App\Services\PaymentService;
use Dompdf\Dompdf;

class Customer extends BaseController
{
    /** Booking milik user yang login; booking orang lain = 404. */
    private function ownBooking(string $code): array
    {
        return $this->db->table('bookings b')
            ->select('b.*, e.event_name, e.slug, e.event_date, e.start_time, e.end_time, e.venue, e.city, e.poster')
            ->join('events e', 'e.id = b.event_id')
            ->where(['b.booking_code' => $code, 'b.user_id' => me('id')])->get()->getRowArray()
            ?? $this->notFound('Pesanan tidak ditemukan.');
    }

    private function items(int $bookingId): array
    {
        return $this->db->table('booking_items bi')->select('bi.*, tc.ticket_name')
            ->join('ticket_categories tc', 'tc.id = bi.ticket_category_id')
            ->where('bi.booking_id', $bookingId)->get()->getResultArray();
    }

    private function ticketsQuery()
    {
        return $this->db->table('e_tickets t')
            ->select('t.*, tc.ticket_name, b.booking_code, e.event_name, e.slug, e.event_date, e.start_time, e.venue, e.city, e.poster')
            ->join('booking_items bi', 'bi.id = t.booking_item_id')
            ->join('ticket_categories tc', 'tc.id = bi.ticket_category_id')
            ->join('bookings b', 'b.id = bi.booking_id')
            ->join('events e', 'e.id = b.event_id')
            ->where('b.user_id', me('id'));
    }

    public function dashboard()
    {
        (new BookingService())->expireStale();
        $uid = me('id');

        return view('customer/dashboard', [
            'pending' => $this->db->table('bookings b')->select('b.*, e.event_name')->join('events e', 'e.id = b.event_id')
                ->where(['b.user_id' => $uid, 'b.status' => 'Pending'])->orderBy('b.expired_at')->get()->getResultArray(),
            'upcoming' => $this->ticketsQuery()->where('e.event_date >=', date('Y-m-d'))->where('t.status', 'Valid')
                ->orderBy('e.event_date')->get()->getResultArray(),
            'recent' => $this->db->table('bookings b')->select('b.*, e.event_name, e.event_date')->join('events e', 'e.id = b.event_id')
                ->where('b.user_id', $uid)->orderBy('b.booking_date', 'DESC')->limit(5)->get()->getResultArray(),
            'counts' => $this->db->query(
                "SELECT COUNT(*) total, SUM(status='Paid') paid, COALESCE(SUM(CASE WHEN status='Paid' THEN total_amount END),0) spent FROM bookings WHERE user_id = ?",
                [$uid]
            )->getRowArray(),
        ]);
    }

    public function checkout(string $slug)
    {
        (new BookingService())->expireStale();
        $e = $this->db->table('events')->where(['slug' => $slug, 'status' => 'published', 'deleted_at' => null])->get()->getRowArray();
        if (! $e || $e['event_date'] < date('Y-m-d')) {
            return redirect()->to('/events')->with('error', 'Acara ini tidak sedang dijual.');
        }
        $tickets = $this->db->table('ticket_categories')->where(['event_id' => $e['id'], 'deleted_at' => null, 'status' => 'active'])
            ->orderBy('price')->get()->getResultArray();
        $user = $this->db->table('users')->where('id', me('id'))->get()->getRowArray();

        return view('customer/checkout', ['e' => $e, 'tickets' => $tickets, 'user' => $user, 'fee' => (float) setting('admin_fee', 5000),
            'pre' => array_map('intval', (array) $this->request->getGet('qty'))]);
    }

    public function book()
    {
        $rules = [
            'event_id'    => 'required|is_natural_no_zero',
            'buyer_name'  => ['label' => 'Nama pemesan', 'rules' => 'required|max_length[120]'],
            'buyer_email' => ['label' => 'Email pemesan', 'rules' => 'required|valid_email'],
            'buyer_phone' => ['label' => 'Nomor HP', 'rules' => 'required|regex_match[/^[0-9+ ]{8,20}$/]'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        try {
            $code = (new BookingService())->create(
                (int) me('id'),
                (int) $this->request->getPost('event_id'),
                (array) $this->request->getPost('qty'),
                ['name' => $this->request->getPost('buyer_name'), 'email' => $this->request->getPost('buyer_email'), 'phone' => $this->request->getPost('buyer_phone')],
                (array) $this->request->getPost('attendees'),
            );
        } catch (\RuntimeException $ex) {
            return $this->back($ex->getMessage());
        }

        return redirect()->to("/my/bookings/{$code}")->with('success', 'Tiket sudah kami tahan untuk Anda. Selesaikan pembayaran sebelum batas waktu.');
    }

    public function bookings()
    {
        (new BookingService())->expireStale();
        $status = $this->request->getGet('status');
        $b      = $this->db->table('bookings b')->select('b.*, e.event_name, e.event_date')->join('events e', 'e.id = b.event_id')
            ->where('b.user_id', me('id'))->orderBy('b.booking_date', 'DESC');
        if (in_array($status, ['Pending', 'Paid', 'Expired', 'Cancelled'], true)) {
            $b->where('b.status', $status);
        }

        return view('customer/bookings', ['rows' => $b->get()->getResultArray(), 'status' => $status]);
    }

    public function booking(string $code)
    {
        (new BookingService())->expireStale();
        $b = $this->ownBooking($code);

        return view('customer/booking', [
            'b'        => $b,
            'items'    => $this->items((int) $b['id']),
            'payment'  => $this->db->table('payments')->where('booking_id', $b['id'])->orderBy('id', 'DESC')->get()->getRowArray(),
            'tickets'  => $b['status'] === 'Paid' ? $this->ticketsQuery()->where('b.id', $b['id'])->get()->getResultArray() : [],
            'methods'  => PaymentService::METHODS,
        ]);
    }

    public function cancel(string $code)
    {
        $b = $this->ownBooking($code);
        if (! (new BookingService())->release((int) $b['id'], 'Cancelled')) {
            return redirect()->back()->with('error', 'Pesanan ini tidak bisa dibatalkan.');
        }
        log_activity('booking.cancel', "Booking {$code} dibatalkan customer");

        return redirect()->to("/my/bookings/{$code}")->with('success', 'Pesanan dibatalkan dan tiket dikembalikan ke stok.');
    }

    public function pay(string $code)
    {
        $b = $this->ownBooking($code);
        try {
            $p = (new PaymentService())->create($b, (string) $this->request->getPost('method'));
        } catch (\RuntimeException $ex) {
            return redirect()->back()->with('error', $ex->getMessage());
        }

        return redirect()->to('/my/payments/' . $p['payment_reference']);
    }

    private function ownPayment(string $ref): array
    {
        return $this->db->table('payments p')->select('p.*, b.booking_code, b.expired_at, b.status AS booking_status, b.total_amount, e.event_name')
            ->join('bookings b', 'b.id = p.booking_id')->join('events e', 'e.id = b.event_id')
            ->where(['p.payment_reference' => $ref, 'b.user_id' => me('id')])->get()->getRowArray()
            ?? $this->notFound('Pembayaran tidak ditemukan.');
    }

    public function payment(string $ref)
    {
        $p = $this->ownPayment($ref);
        if ($p['payment_status'] !== 'Pending') {
            return redirect()->to('/my/bookings/' . $p['booking_code']);
        }

        return view('customer/payment', ['p' => $p, 'methods' => PaymentService::METHODS]);
    }

    /**
     * Sandbox: tombol "Saya sudah bayar" berperan sebagai gateway. Payload ditandatangani lalu
     * diproses lewat jalur yang sama dengan POST /webhooks/payment.
     */
    public function simulate(string $ref)
    {
        $p   = $this->ownPayment($ref);
        $raw = json_encode([
            'gateway_event_id'  => 'SBX-' . bin2hex(random_bytes(6)),
            'payment_reference' => $p['payment_reference'],
            'status'            => 'paid',
            'amount'            => (float) $p['amount'],
        ]);
        [$code, $msg] = (new PaymentService())->handleCallback($raw, PaymentService::sign($raw));

        return redirect()->to('/my/bookings/' . $p['booking_code'])
            ->with($code === 200 && str_starts_with($msg, 'lunas') ? 'success' : 'error', $code === 200 && str_starts_with($msg, 'lunas') ? 'Pembayaran diterima. E-ticket sudah terbit.' : "Pembayaran tidak diproses: {$msg}.");
    }

    public function receipt(string $code)
    {
        $b = $this->ownBooking($code);
        if ($b['status'] !== 'Paid') {
            return redirect()->to("/my/bookings/{$code}");
        }

        return view('customer/receipt', [
            'b' => $b, 'items' => $this->items((int) $b['id']),
            'p' => $this->db->table('payments')->where(['booking_id' => $b['id'], 'payment_status' => 'Paid'])->get()->getRowArray(),
        ]);
    }

    public function tickets()
    {
        $rows = $this->ticketsQuery()->orderBy('e.event_date', 'DESC')->orderBy('t.id')->get()->getResultArray();

        return view('customer/tickets', ['rows' => $rows]);
    }

    public function ticketPdf(string $ticketCode)
    {
        $t = $this->ticketsQuery()->where('t.ticket_code', $ticketCode)->get()->getRowArray() ?? $this->notFound('Tiket tidak ditemukan.');
        $pdf = new Dompdf(['isRemoteEnabled' => false, 'chroot' => FCPATH]);
        $pdf->loadHtml(view('pdf/eticket', ['t' => $t]));
        $pdf->setPaper('A5', 'portrait');
        $pdf->render();

        return $this->response->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $t['ticket_code'] . '.pdf"')
            ->setBody($pdf->output());
    }

    public function profile()
    {
        return view('customer/profile', ['u' => $this->db->table('users')->where('id', me('id'))->get()->getRowArray()]);
    }

    public function saveProfile()
    {
        $id = me('id');
        if (! $this->validate([
            'name'  => ['label' => 'Nama', 'rules' => 'required|min_length[3]|max_length[120]'],
            'email' => ['label' => 'Email', 'rules' => "required|valid_email|is_unique[users.email,id,{$id}]", 'errors' => ['is_unique' => 'Email ini dipakai akun lain.']],
            'phone' => ['label' => 'Nomor HP', 'rules' => 'permit_empty|regex_match[/^[0-9+ ]{8,20}$/]'],
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = ['name' => trim($this->request->getPost('name')), 'email' => strtolower(trim($this->request->getPost('email'))), 'phone' => $this->request->getPost('phone') ?: null];
        $this->db->table('users')->where('id', $id)->update($data + ['updated_at' => date('Y-m-d H:i:s')]);
        session()->set('user', array_merge(me(), ['name' => $data['name'], 'email' => $data['email']]));

        return redirect()->back()->with('success', 'Profil disimpan.');
    }

    public function savePassword()
    {
        $u = $this->db->table('users')->where('id', me('id'))->get()->getRowArray();
        if (! password_verify((string) $this->request->getPost('current'), $u['password'])) {
            return redirect()->back()->with('error', 'Password lama salah.');
        }
        if (! $this->validate(['password' => 'required|min_length[8]', 'confirm' => 'required|matches[password]'])) {
            return redirect()->back()->with('error', 'Password baru minimal 8 karakter dan harus sama.');
        }
        $this->db->table('users')->where('id', $u['id'])->update(['password' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT)]);
        log_activity('auth.password', 'Ganti password');

        return redirect()->back()->with('success', 'Password diganti.');
    }
}
