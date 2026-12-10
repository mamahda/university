<?php

if (! function_exists('mulai_sesi')) {
    /**
     * Ganti ID sesi lalu simpan identitas pengguna yang berhasil masuk.
     *
     * @param array{id_user: int|string, name: string, email: string, role: string} $user
     */
    function mulai_sesi(array $user): void
    {
        session()->regenerate();
        session()->set([
            'isLoggedIn' => true,
            'id_user'    => (int) $user['id_user'],
            'name'       => $user['name'],
            'email'      => $user['email'],
            'role'       => $user['role'],
        ]);
    }
}

if (! function_exists('akhiri_sesi')) {
    /**
     * Hapus identitas dari sesi dan ganti ID sesinya.
     */
    function akhiri_sesi(): void
    {
        session()->remove(['isLoggedIn', 'id_user', 'name', 'email', 'role']);
        session()->regenerate(true);
    }
}

if (! function_exists('sudah_login')) {
    function sudah_login(): bool
    {
        return (bool) session()->get('isLoggedIn');
    }
}

if (! function_exists('peran')) {
    /**
     * Peran pengguna yang sedang masuk, atau null untuk tamu.
     */
    function peran(): ?string
    {
        return sudah_login() ? session()->get('role') : null;
    }
}

if (! function_exists('beranda_peran')) {
    /**
     * Halaman tujuan setelah login: admin ke /admin, operator ke /operator, customer ke beranda.
     */
    function beranda_peran(?string $role): string
    {
        return match ($role) {
            'admin'    => base_url('admin'),
            'operator' => base_url('operator'),
            default    => base_url(),
        };
    }
}

if (! function_exists('label_peran')) {
    function label_peran(?string $role): string
    {
        return match ($role) {
            'admin'    => 'Admin',
            'operator' => 'Operator',
            'customer' => 'Customer',
            default    => 'Tamu',
        };
    }
}

if (! function_exists('inisial')) {
    /**
     * Dua huruf awal nama untuk avatar, misalnya "Budi Santoso" menjadi "BS".
     */
    function inisial(string $nama): string
    {
        $kata = preg_split('/\s+/', trim($nama)) ?: [];
        $huruf = '';
        foreach (array_slice($kata, 0, 2) as $k) {
            $huruf .= mb_strtoupper(mb_substr($k, 0, 1));
        }

        return $huruf !== '' ? $huruf : '?';
    }
}
