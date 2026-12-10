<?php

namespace App\Controllers;

use App\Libraries\IngatSaya;
use App\Models\UserModel;

class AuthController extends BaseController
{
    /** Lima kali salah untuk satu email dari satu IP mengunci login selama satu menit. */
    private const BATAS_GAGAL = 5;
    private const LAMA_KUNCI  = MINUTE;

    /**
     * Hash pengganti untuk email yang tidak terdaftar, supaya password_verify() tetap berjalan
     * dan waktu jawabannya tidak membocorkan email mana yang ada.
     */
    private const HASH_PALSU = '$2y$10$1faYY50hDTOIpRfMi0VZdufOkPS/P0cMtQ4zwtyMqMJPoVOzwhgMW';

    private UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function register()
    {
        if (sudah_login()) {
            return redirect()->to(beranda_peran(peran()));
        }

        return view('auth/register', [
            'title'   => 'Daftar akun ShopEase',
            'halaman' => 'register',
        ]);
    }

    public function store()
    {
        $aturan = [
            'name'             => 'required|min_length[3]|max_length[100]',
            'email'            => 'required|valid_email|max_length[100]|is_unique[users.email]',
            'phone'            => 'permit_empty|regex_match[/^(\+62|62|0)8[0-9]{7,11}$/]',
            'address'          => 'permit_empty|max_length[300]',
            'password'         => 'required|min_length[8]|max_length[72]',
            'password_confirm' => 'required|matches[password]',
        ];

        $pesan = [
            'name' => [
                'required'   => 'Tulis nama lengkap Anda.',
                'min_length' => 'Nama paling sedikit 3 huruf.',
                'max_length' => 'Nama paling banyak 100 huruf.',
            ],
            'email' => [
                'required'    => 'Tulis alamat email Anda.',
                'valid_email' => 'Tulis email yang memakai tanda @, misalnya nama@mail.com.',
                'max_length'  => 'Email paling banyak 100 karakter.',
                'is_unique'   => 'Email ini sudah terdaftar. Masuk saja, atau pakai email lain.',
            ],
            'phone' => [
                'regex_match' => 'Tulis nomor HP yang diawali 08, 62, atau +62, misalnya 081234567890.',
            ],
            'address' => [
                'max_length' => 'Alamat paling banyak 300 karakter.',
            ],
            'password' => [
                'required'   => 'Buat password untuk akun Anda.',
                'min_length' => 'Password paling sedikit 8 karakter.',
                'max_length' => 'Password paling banyak 72 karakter.',
            ],
            'password_confirm' => [
                'required' => 'Ketik ulang password Anda.',
                'matches'  => 'Ketik ulang password yang sama persis.',
            ],
        ];

        $isian = [
            'name'             => trim((string) $this->request->getPost('name')),
            'email'            => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'            => trim((string) $this->request->getPost('phone')),
            'address'          => trim((string) $this->request->getPost('address')),
            'password'         => (string) $this->request->getPost('password'),
            'password_confirm' => (string) $this->request->getPost('password_confirm'),
        ];

        if (! $this->validateData($isian, $aturan, $pesan)) {
            // Isian lama dikembalikan, kecuali password.
            return redirect()->to('register')
                ->with('galat', $this->validator->getErrors())
                ->with('lama', array_diff_key($isian, array_flip(['password', 'password_confirm'])));
        }

        $data = $this->validator->getValidated();

        $this->userModel->insert([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'phone'    => $data['phone'] !== '' ? $data['phone'] : null,
            'address'  => $data['address'] !== '' ? $data['address'] : null,
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role'     => 'customer', // peran selalu ditentukan server, tidak pernah dari form
        ]);

        return redirect()->to('login')
            ->with('sukses', 'Akun ' . $data['email'] . ' sudah dibuat. Silakan masuk.')
            ->with('lama', ['email' => $data['email']]);
    }

    public function login()
    {
        if (sudah_login()) {
            return redirect()->to(beranda_peran(peran()));
        }

        return view('auth/login', [
            'title'   => 'Masuk ke ShopEase',
            'halaman' => 'login',
        ]);
    }

    public function authenticate()
    {
        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        $ingat    = $this->request->getPost('remember') === '1';
        $lama     = ['email' => $email, 'remember' => $ingat];

        if ($email === '' || $password === '') {
            $galat = [];
            if ($email === '') {
                $galat['email'] = 'Tulis email akun Anda.';
            }
            if ($password === '') {
                $galat['password'] = 'Tulis password Anda.';
            }

            return redirect()->to('login')->with('galat', $galat)->with('lama', $lama);
        }

        $kunci = 'gagal_login_' . md5($this->request->getIPAddress() . '|' . $email);
        if ((int) cache($kunci) >= self::BATAS_GAGAL) {
            return redirect()->to('login')
                ->with('galat_form', 'Terlalu banyak percobaan gagal. Coba lagi sekitar 1 menit.')
                ->with('lama', $lama);
        }

        $user  = $this->userModel->cariByEmail($email);
        $cocok = password_verify($password, $user['password'] ?? self::HASH_PALSU) && $user !== null;

        if (! $cocok) {
            cache()->save($kunci, (int) cache($kunci) + 1, self::LAMA_KUNCI);

            return redirect()->to('login')
                ->with('galat_form', 'Email atau password salah.')
                ->with('lama', $lama);
        }

        cache()->delete($kunci);
        mulai_sesi($user);

        $tujuan = redirect()->to(beranda_peran($user['role']))
            ->with('sukses', 'Halo, ' . $user['name'] . '. Kamu berhasil masuk.');

        if ($ingat) {
            $tujuan->setCookie(IngatSaya::NAMA, (new IngatSaya())->buat($user), IngatSaya::UMUR, '', '/', '', null, true, 'Lax');
        }

        return $tujuan;
    }

    public function logout()
    {
        akhiri_sesi();

        return redirect()->to('login')
            ->deleteCookie(IngatSaya::NAMA)
            ->with('sukses', 'Kamu sudah keluar. Sampai jumpa lagi.');
    }
}
