<?php

namespace App\Controllers\Admin;

class Settings extends AdminBase
{
    public function index()
    {
        return view('admin/settings', [
            's' => array_column($this->db->table('settings')->get()->getResultArray(), 'value', 'key'),
            'pendingEvents' => $this->db->table('events e')->select('e.id, e.event_name, e.event_date, u.name organizer')
                ->join('users u', 'u.id = e.organizer_id')->where(['e.status' => 'pending', 'e.deleted_at' => null])->get()->getResultArray(),
        ]);
    }

    public function save()
    {
        if (! $this->validate([
            'app_name'        => ['label' => 'Nama aplikasi', 'rules' => 'required|max_length[60]'],
            'admin_fee'       => ['label' => 'Biaya admin', 'rules' => 'required|is_natural'],
            'booking_timeout' => ['label' => 'Batas bayar', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[1440]'],
            'support_email'   => ['label' => 'Email bantuan', 'rules' => 'required|valid_email'],
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        foreach (['app_name', 'admin_fee', 'booking_timeout', 'support_email'] as $k) {
            $this->db->table('settings')->replace(['key' => $k, 'value' => trim((string) $this->request->getPost($k))]);
        }
        $this->db->table('settings')->replace(['key' => 'require_approval', 'value' => $this->request->getPost('require_approval') ? '1' : '0']);
        log_activity('settings.save', 'Ubah pengaturan');

        return redirect()->back()->with('success', 'Pengaturan disimpan.');
    }

    public function logs()
    {
        $q = trim((string) $this->request->getGet('q'));
        $b = $this->db->table('activity_logs a')->select('a.*, u.name, u.email')->join('users u', 'u.id = a.user_id', 'left')->orderBy('a.id', 'DESC');
        if ($q !== '') {
            $b->groupStart()->like('a.activity', $q)->orLike('a.description', $q)->orLike('u.name', $q)->groupEnd();
        }

        return view('admin/logs', ['rows' => $b->limit(150)->get()->getResultArray(), 'q' => $q]);
    }
}
