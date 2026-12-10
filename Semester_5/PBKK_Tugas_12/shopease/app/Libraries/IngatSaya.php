<?php

namespace App\Libraries;

use App\Models\UserModel;
use Config\Encryption;

/**
 * Cookie "Ingat saya": id pengguna, waktu kedaluwarsa, dan tanda tangan HMAC.
 * Tidak ada password di dalamnya. Tanda tangan ikut memuat hash password,
 * jadi cookie lama otomatis tidak berlaku setelah password diganti.
 */
class IngatSaya
{
    public const NAMA = 'remember_me';
    public const UMUR = 30 * DAY; // 30 hari

    public function buat(array $user): string
    {
        $kedaluwarsa = time() + self::UMUR;
        $data        = $user['id_user'] . '|' . $kedaluwarsa;

        return $data . '|' . $this->tandaTangan($data, $user['password']);
    }

    /**
     * Kembalikan pengguna bila cookie sah, atau null bila palsu, rusak, atau kedaluwarsa.
     */
    public function baca(?string $nilai): ?array
    {
        if ($nilai === null || substr_count($nilai, '|') !== 2) {
            return null;
        }

        [$id, $kedaluwarsa, $tanda] = explode('|', $nilai);
        if (! ctype_digit($id) || ! ctype_digit($kedaluwarsa) || (int) $kedaluwarsa < time()) {
            return null;
        }

        $user = (new UserModel())->find((int) $id);
        if ($user === null) {
            return null;
        }

        $harusnya = $this->tandaTangan($id . '|' . $kedaluwarsa, $user['password']);

        return hash_equals($harusnya, $tanda) ? $user : null;
    }

    private function tandaTangan(string $data, string $hashPassword): string
    {
        $kunci = (string) config(Encryption::class)->key;

        return hash_hmac('sha256', $data . '|' . $hashPassword, $kunci);
    }
}
