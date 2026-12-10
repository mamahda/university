<?php

namespace App\Controllers;

use App\Models\UserModel;

class AccountController extends BaseController
{
    public function profil()
    {
        $user = (new UserModel())
            ->select('id_user, name, email, role, phone, address, created_at')
            ->find((int) session()->get('id_user'));

        if ($user === null) {
            // Akun sudah dihapus dari database sementara sesinya masih hidup.
            akhiri_sesi();

            return redirect()->to('login')->with('info', 'Akun Anda tidak ditemukan. Silakan masuk lagi.');
        }

        return view('account/profil', [
            'title'   => 'Profil ' . $user['name'] . ' | ShopEase',
            'halaman' => 'profil',
            'user'    => $user,
            'akses'   => $this->petaAkses($user['role']),
        ]);
    }

    /**
     * Daftar halaman dan apakah peran ini boleh membukanya, sesuai filter di Routes.php.
     *
     * @return list<array{alamat: string, nama: string, boleh: bool}>
     */
    private function petaAkses(string $role): array
    {
        return [
            ['alamat' => '/', 'nama' => 'Beranda dan katalog', 'boleh' => true],
            ['alamat' => '/profil', 'nama' => 'Profil akun', 'boleh' => true],
            ['alamat' => '/operator', 'nama' => 'Dashboard operator', 'boleh' => $role === 'operator'],
            ['alamat' => '/admin', 'nama' => 'Dashboard admin', 'boleh' => $role === 'admin'],
        ];
    }
}
