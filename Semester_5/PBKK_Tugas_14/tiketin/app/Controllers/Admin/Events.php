<?php

namespace App\Controllers\Admin;

use App\Models\EventModel;
use App\Models\TicketCategoryModel;

class Events extends AdminBase
{
    public function index()
    {
        $status = $this->request->getGet('status');
        $q      = trim((string) $this->request->getGet('q'));
        $b      = $this->scope($this->db->table('events e')
            ->select('e.*, c.category_name, u.name AS organizer, COALESCE(SUM(tc.quota),0) quota, COALESCE(SUM(tc.sold_qty),0) sold, COALESCE(SUM(tc.reserved_qty),0) reserved')
            ->join('event_categories c', 'c.id = e.category_id')->join('users u', 'u.id = e.organizer_id')
            ->join('ticket_categories tc', 'tc.event_id = e.id AND tc.deleted_at IS NULL', 'left')
            ->where('e.deleted_at', null)->groupBy('e.id')->orderBy('e.event_date', 'DESC'));
        if (in_array($status, ['draft', 'pending', 'published', 'archived'], true)) {
            $b->where('e.status', $status);
        }
        if ($q !== '') {
            $b->groupStart()->like('e.event_name', $q)->orLike('e.venue', $q)->groupEnd();
        }
        $counts = array_column($this->scope($this->db->table('events e')->select('e.status, COUNT(*) n')->where('e.deleted_at', null)->groupBy('e.status'))->get()->getResultArray(), 'n', 'status');

        return view('admin/events', ['rows' => $b->get()->getResultArray(), 'status' => $status, 'q' => $q, 'counts' => $counts]);
    }

    public function form(?int $id = null)
    {
        $e = $id ? $this->ownEvent($id) : null;

        return view('admin/event_form', [
            'e'          => $e,
            'categories' => $this->db->table('event_categories')->where('deleted_at', null)->orderBy('category_name')->get()->getResultArray(),
            'officers'   => $this->db->table('users u')->select('u.id, u.name')->join('roles r', 'r.id = u.role_id')
                ->where(['r.role_name' => 'officer', 'u.deleted_at' => null, 'u.status' => 'active'])->get()->getResultArray(),
            'assigned'   => $id ? array_map('intval', array_column($this->db->table('event_officers')->where('event_id', $id)->get()->getResultArray(), 'officer_id')) : [],
            'approval'   => setting('require_approval') === '1',
        ]);
    }

    public function save()
    {
        $id    = (int) $this->request->getPost('id');
        $old   = $id ? $this->ownEvent($id) : null;
        $rules = [
            'event_name'  => ['label' => 'Nama acara', 'rules' => 'required|max_length[150]'],
            'category_id' => ['label' => 'Kategori', 'rules' => 'required|is_not_unique[event_categories.id]'],
            'event_date'  => ['label' => 'Tanggal', 'rules' => 'required|valid_date[Y-m-d]'],
            'start_time'  => ['label' => 'Jam mulai', 'rules' => 'required|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]'],
            'end_time'    => ['label' => 'Jam selesai', 'rules' => 'permit_empty|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]'],
            'venue'       => ['label' => 'Tempat', 'rules' => 'required|max_length[150]'],
            'city'        => ['label' => 'Kota', 'rules' => 'permit_empty|max_length[60]'],
            'status'      => ['label' => 'Status', 'rules' => 'required|in_list[draft,published,archived]'],
            'poster'      => ['label' => 'Poster', 'rules' => 'permit_empty|uploaded[poster]|is_image[poster]|mime_in[poster,image/jpeg,image/png,image/webp]|max_size[poster,2048]'],
        ];
        $file = $this->request->getFile('poster');
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            unset($rules['poster']);
        }
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $status = $this->request->getPost('status');
        // Persetujuan admin (opsional): organizer yang menayangkan acara masuk antrean "pending".
        if ($status === 'published' && $this->isOrganizer() && setting('require_approval') === '1' && ($old['status'] ?? '') !== 'published') {
            $status = 'pending';
        }

        $data = [
            'category_id' => (int) $this->request->getPost('category_id'),
            'event_name'  => trim($this->request->getPost('event_name')),
            'description' => $this->request->getPost('description'),
            'event_date'  => $this->request->getPost('event_date'),
            'start_time'  => $this->request->getPost('start_time'),
            'end_time'    => $this->request->getPost('end_time') ?: null,
            'venue'       => trim($this->request->getPost('venue')),
            'address'     => $this->request->getPost('address') ?: null,
            'city'        => $this->request->getPost('city') ?: null,
            'status'      => $status,
        ];
        if (isset($rules['poster'])) {
            $name = $file->getRandomName();
            $file->move(FCPATH . 'uploads/posters', $name);
            $data['poster'] = 'uploads/posters/' . $name;
            if ($old && str_starts_with((string) $old['poster'], 'uploads/') && is_file(FCPATH . $old['poster'])) {
                @unlink(FCPATH . $old['poster']);
            }
        }

        $m = new EventModel();
        if ($old) {
            $m->update($id, $data);
        } else {
            $slug = url_title($data['event_name'], '-', true);
            $data['slug']         = $this->db->table('events')->where('slug', $slug)->countAllResults() ? $slug . '-' . substr(bin2hex(random_bytes(2)), 0, 4) : $slug;
            $data['organizer_id'] = me('id');
            $id                   = $m->insert($data);
        }

        // Penugasan petugas check-in
        $this->db->table('event_officers')->where('event_id', $id)->delete();
        foreach (array_unique(array_map('intval', (array) $this->request->getPost('officers'))) as $oid) {
            $this->db->table('event_officers')->insert(['event_id' => $id, 'officer_id' => $oid, 'assigned_at' => date('Y-m-d H:i:s')]);
        }
        log_activity('event.save', "Simpan acara {$data['event_name']} ({$status})");

        $msg = $status === 'pending' ? 'Acara disimpan dan menunggu persetujuan admin.' : 'Acara disimpan.';

        return redirect()->to($old ? '/admin/events' : "/admin/events/{$id}/tickets")->with('success', $old ? $msg : $msg . ' Sekarang tambahkan kategori tiketnya.');
    }

    public function status(int $id)
    {
        $e  = $this->ownEvent($id);
        $to = (string) $this->request->getPost('to');
        if (! in_array($to, ['published', 'archived', 'draft'], true)) {
            return redirect()->back()->with('error', 'Status tidak dikenal.');
        }
        if ($to === 'published' && $this->isOrganizer() && setting('require_approval') === '1') {
            $to = 'pending';
        }
        (new EventModel())->update($id, ['status' => $to]);
        log_activity('event.status', "{$e['event_name']} -> {$to}");

        return redirect()->back()->with('success', 'Status acara diperbarui.');
    }

    /** Acara yang sudah punya transaksi diarsipkan, bukan dihapus. */
    public function delete(int $id)
    {
        $e = $this->ownEvent($id);
        if ($this->db->table('bookings')->where('event_id', $id)->countAllResults()) {
            (new EventModel())->update($id, ['status' => 'archived']);

            return redirect()->back()->with('success', 'Acara punya transaksi, jadi diarsipkan (tidak dihapus).');
        }
        (new EventModel())->delete($id);
        log_activity('event.delete', $e['event_name']);

        return redirect()->back()->with('success', 'Acara dihapus.');
    }

    public function tickets(int $id)
    {
        $e = $this->ownEvent($id);

        return view('admin/tickets', [
            'e'    => $e,
            'rows' => $this->db->table('ticket_categories')->where(['event_id' => $id, 'deleted_at' => null])->orderBy('price')->get()->getResultArray(),
            'edit' => ($tid = (int) $this->request->getGet('edit')) ? (new TicketCategoryModel())->where('event_id', $id)->find($tid) : null,
        ]);
    }

    public function saveTicket(int $id)
    {
        $this->ownEvent($id);
        $rules = [
            'ticket_name'   => ['label' => 'Nama tiket', 'rules' => 'required|max_length[80]'],
            'price'         => ['label' => 'Harga', 'rules' => 'required|decimal|greater_than_equal_to[0]'],
            'quota'         => ['label' => 'Kuota', 'rules' => 'required|is_natural_no_zero'],
            'max_per_order' => ['label' => 'Maks per pesanan', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[20]'],
            'sale_start'    => ['label' => 'Mulai jual', 'rules' => 'permit_empty|valid_date'],
            'sale_end'      => ['label' => 'Akhir jual', 'rules' => 'permit_empty|valid_date'],
            'status'        => 'required|in_list[active,inactive]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $start = $this->request->getPost('sale_start') ?: null;
        $end   = $this->request->getPost('sale_end') ?: null;
        if ($start && $end && strtotime($end) <= strtotime($start)) {
            return $this->back('Akhir penjualan harus setelah mulai penjualan.');
        }

        $tid  = (int) $this->request->getPost('tid');
        $data = [
            'event_id' => $id, 'ticket_name' => trim($this->request->getPost('ticket_name')), 'price' => $this->request->getPost('price'),
            'quota' => (int) $this->request->getPost('quota'), 'max_per_order' => (int) $this->request->getPost('max_per_order'),
            'sale_start' => $start ? date('Y-m-d H:i:s', strtotime($start)) : null, 'sale_end' => $end ? date('Y-m-d H:i:s', strtotime($end)) : null,
            'status' => $this->request->getPost('status'),
        ];
        $m = new TicketCategoryModel();
        if ($tid) {
            $tc = $m->where('event_id', $id)->find($tid) ?? $this->notFound();
            if ($data['quota'] < $tc['sold_qty'] + $tc['reserved_qty']) {
                return $this->back('Kuota tidak boleh di bawah tiket terjual + ditahan (' . ($tc['sold_qty'] + $tc['reserved_qty']) . ').');
            }
            $m->update($tid, $data);
        } else {
            $m->insert($data);
        }
        log_activity('ticket.save', "Kategori tiket {$data['ticket_name']}");

        return redirect()->to("/admin/events/{$id}/tickets")->with('success', 'Kategori tiket disimpan.');
    }

    public function deleteTicket(int $id, int $tid)
    {
        $this->ownEvent($id);
        $m  = new TicketCategoryModel();
        $tc = $m->where('event_id', $id)->find($tid) ?? $this->notFound();
        if ($tc['sold_qty'] + $tc['reserved_qty'] > 0) {
            $m->update($tid, ['status' => 'inactive']);

            return redirect()->back()->with('success', 'Tiket ini sudah laku, jadi hanya dinonaktifkan.');
        }
        $m->delete($tid);

        return redirect()->back()->with('success', 'Kategori tiket dihapus.');
    }
}
