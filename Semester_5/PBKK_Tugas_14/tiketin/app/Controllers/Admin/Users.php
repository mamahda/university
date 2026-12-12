<?php

namespace App\Controllers\Admin;

use App\Models\UserModel;

class Users extends AdminBase
{
    public function index()
    {
        $role = $this->request->getGet('role');
        $q    = trim((string) $this->request->getGet('q'));
        $b    = $this->db->table('users u')->select('u.*, r.role_name')->join('roles r', 'r.id = u.role_id')
            ->where('u.deleted_at', null)->orderBy('r.id')->orderBy('u.name');
        if ($role) {
            $b->where('r.role_name', $role);
        }
        if ($q !== '') {
            $b->groupStart()->like('u.name', $q)->orLike('u.email', $q)->groupEnd();
        }
        $counts = array_column($this->db->query('SELECT r.role_name, COUNT(u.id) n FROM roles r LEFT JOIN users u ON u.role_id = r.id AND u.deleted_at IS NULL GROUP BY r.id')->getResultArray(), 'n', 'role_name');

        return view('admin/users', ['rows' => $b->get()->getResultArray(), 'role' => $role, 'q' => $q, 'counts' => $counts]);
    }

    public function form(?int $id = null)
    {
        $u = $id ? ((new UserModel())->find($id) ?? $this->notFound()) : null;

        return view('admin/user_form', ['u' => $u, 'roles' => $this->db->table('roles')->get()->getResultArray()]);
    }

    public function save()
    {
        $id    = (int) $this->request->getPost('id');
        $rules = [
            'name'    => ['label' => 'Nama', 'rules' => 'required|min_length[3]|max_length[120]'],
            'email'   => ['label' => 'Email', 'rules' => 'required|valid_email|is_unique[users.email,id,' . $id . ']', 'errors' => ['is_unique' => 'Email ini sudah dipakai.']],
            'role_id' => ['label' => 'Role', 'rules' => 'required|is_not_unique[roles.id]'],
            'phone'   => ['label' => 'Nomor HP', 'rules' => 'permit_empty|regex_match[/^[0-9+ ]{8,20}$/]'],
            'password' => ['label' => 'Password', 'rules' => ($id ? 'permit_empty|' : 'required|') . 'min_length[8]'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        if ($id === (int) me('id') && (int) $this->request->getPost('role_id') !== (int) $this->db->table('roles')->where('role_name', 'admin')->get()->getRow('id')) {
            return $this->back('Anda tidak bisa menurunkan role akun sendiri.');
        }

        $data = [
            'name' => trim($this->request->getPost('name')), 'email' => strtolower(trim($this->request->getPost('email'))),
            'role_id' => (int) $this->request->getPost('role_id'), 'phone' => $this->request->getPost('phone') ?: null,
        ];
        if ($pw = $this->request->getPost('password')) {
            $data['password'] = password_hash($pw, PASSWORD_DEFAULT);
        }
        $m = new UserModel();
        $id ? $m->update($id, $data) : $id = $m->insert($data + ['status' => 'active']);
        log_activity('user.save', "Simpan akun {$data['email']}");

        return redirect()->to('/admin/users')->with('success', 'Akun disimpan.');
    }

    public function toggle(int $id)
    {
        if ($id === (int) me('id')) {
            return redirect()->back()->with('error', 'Anda tidak bisa menonaktifkan akun sendiri.');
        }
        $u = (new UserModel())->find($id) ?? $this->notFound();
        $to = $u['status'] === 'active' ? 'inactive' : 'active';
        (new UserModel())->update($id, ['status' => $to]);
        log_activity('user.status', "{$u['email']} -> {$to}");

        return redirect()->back()->with('success', "Akun {$u['name']} " . ($to === 'active' ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function delete(int $id)
    {
        if ($id === (int) me('id')) {
            return redirect()->back()->with('error', 'Anda tidak bisa menghapus akun sendiri.');
        }
        $u = (new UserModel())->find($id) ?? $this->notFound();
        (new UserModel())->delete($id); // soft delete: riwayat transaksi tetap utuh
        log_activity('user.delete', "Hapus akun {$u['email']}");

        return redirect()->back()->with('success', "Akun {$u['name']} dihapus.");
    }
}
