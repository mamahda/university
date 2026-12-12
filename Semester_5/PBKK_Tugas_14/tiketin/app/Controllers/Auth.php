<?php

namespace App\Controllers;

use App\Models\UserModel;

class Auth extends BaseController
{
    public function login()
    {
        return me() ? redirect()->to('/dashboard') : view('auth/login');
    }

    public function attempt()
    {
        // 5 percobaan per menit per IP
        if (! service('throttler')->check('login-' . md5($this->request->getIPAddress()), 5, MINUTE)) {
            return $this->back('Terlalu banyak percobaan. Coba lagi dalam satu menit.');
        }
        if (! $this->validate(['email' => 'required|valid_email', 'password' => 'required'])) {
            return $this->back('Isi email dan password dengan benar.');
        }

        $u = $this->db->table('users u')->select('u.*, r.role_name')->join('roles r', 'r.id = u.role_id')
            ->where(['u.email' => strtolower(trim($this->request->getPost('email'))), 'u.deleted_at' => null])->get()->getRowArray();

        if (! $u || ! password_verify((string) $this->request->getPost('password'), $u['password'])) {
            return $this->back('Email atau password salah.');
        }
        if ($u['status'] !== 'active') {
            return $this->back('Akun Anda dinonaktifkan. Hubungi admin.');
        }

        session()->regenerate(true);
        session()->set('user', ['id' => (int) $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role_name']]);
        log_activity('auth.login', 'Login berhasil', (int) $u['id']);

        $to = session('intended');
        session()->remove('intended');

        return redirect()->to($to ?: '/dashboard');
    }

    /** Arahkan ke beranda sesuai role. */
    public function home()
    {
        return redirect()->to(me('role') === 'customer' ? '/my' : '/admin');
    }

    public function register()
    {
        return view('auth/register');
    }

    public function store()
    {
        $rules = [
            'name'     => ['label' => 'Nama', 'rules' => 'required|min_length[3]|max_length[120]'],
            'email'    => ['label' => 'Email', 'rules' => 'required|valid_email|is_unique[users.email]', 'errors' => ['is_unique' => 'Email ini sudah terdaftar.']],
            'phone'    => ['label' => 'Nomor HP', 'rules' => 'permit_empty|regex_match[/^[0-9+ ]{8,20}$/]'],
            'password' => ['label' => 'Password', 'rules' => 'required|min_length[8]'],
            'confirm'  => ['label' => 'Ulangi password', 'rules' => 'required|matches[password]', 'errors' => ['matches' => 'Password tidak sama.']],
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $id = (new UserModel())->insert([
            'role_id'  => $this->db->table('roles')->where('role_name', 'customer')->get()->getRow('id'),
            'name'     => trim($this->request->getPost('name')),
            'email'    => strtolower(trim($this->request->getPost('email'))),
            'phone'    => $this->request->getPost('phone') ?: null,
            'password' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
            'status'   => 'active',
        ]);
        log_activity('auth.register', 'Registrasi customer', (int) $id);

        return redirect()->to('/login')->with('success', 'Akun dibuat. Silakan masuk.');
    }

    public function logout()
    {
        if (me()) {
            log_activity('auth.logout', 'Logout');
        }
        session()->destroy();

        return redirect()->to('/login')->with('success', 'Anda sudah keluar.');
    }

    public function forgot()
    {
        return view('auth/forgot');
    }

    public function sendReset()
    {
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $u     = $this->db->table('users')->where(['email' => $email, 'deleted_at' => null])->get()->getRowArray();
        $msg   = 'Jika email terdaftar, tautan reset sudah dikirim.';

        if ($u) {
            $token = bin2hex(random_bytes(20));
            $this->db->table('users')->where('id', $u['id'])->update([
                'reset_token' => hash('sha256', $token), 'reset_expires' => date('Y-m-d H:i:s', time() + 1800),
            ]);
            // shortcut: SMTP belum dikonfigurasi, jadi di development tautan ditampilkan langsung; kirim lewat email sebelum produksi.
            if (ENVIRONMENT !== 'production') {
                $msg .= ' (Mode demo) Tautan: ' . site_url('reset-password/' . $token);
            }
        }

        return redirect()->back()->with('success', $msg);
    }

    public function reset(string $token)
    {
        $u = $this->db->table('users')->where('reset_token', hash('sha256', $token))
            ->where('reset_expires >', date('Y-m-d H:i:s'))->get()->getRowArray();

        return $u ? view('auth/reset', ['token' => $token]) : redirect()->to('/forgot-password')->with('error', 'Tautan reset tidak valid atau sudah kedaluwarsa.');
    }

    public function doReset()
    {
        $token = (string) $this->request->getPost('token');
        if (! $this->validate(['password' => 'required|min_length[8]', 'confirm' => 'required|matches[password]'])) {
            return $this->back('Password minimal 8 karakter dan harus sama.');
        }
        $u = $this->db->table('users')->where('reset_token', hash('sha256', $token))
            ->where('reset_expires >', date('Y-m-d H:i:s'))->get()->getRowArray();
        if (! $u) {
            return redirect()->to('/forgot-password')->with('error', 'Tautan reset tidak valid atau sudah kedaluwarsa.');
        }
        $this->db->table('users')->where('id', $u['id'])->update([
            'password' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT), 'reset_token' => null, 'reset_expires' => null,
        ]);
        log_activity('auth.reset', 'Reset password', (int) $u['id']);

        return redirect()->to('/login')->with('success', 'Password diganti. Silakan masuk.');
    }
}
