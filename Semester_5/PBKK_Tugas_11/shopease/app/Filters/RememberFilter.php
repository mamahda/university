<?php

namespace App\Filters;

use App\Libraries\IngatSaya;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Berjalan di semua halaman. Bila sesi sudah habis tetapi cookie "Ingat saya" masih sah,
 * pengguna dimasukkan kembali tanpa login ulang. Cookie palsu atau rusak ditolak, lalu
 * dihapus di after() supaya ikut terhapus juga saat responsnya berupa redirect.
 */
class RememberFilter implements FilterInterface
{
    private static bool $hapusCookie = false;

    public function before(RequestInterface $request, $arguments = null)
    {
        helper('auth');

        $nilai = $request->getCookie(IngatSaya::NAMA);
        if (session()->get('isLoggedIn') || $nilai === null) {
            return null;
        }

        $user = (new IngatSaya())->baca($nilai);
        if ($user !== null) {
            mulai_sesi($user);
        } else {
            self::$hapusCookie = true;
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        if (self::$hapusCookie) {
            $response->deleteCookie(IngatSaya::NAMA);
        }

        return $response;
    }
}
