<?php

namespace App\Filters;

use App\Libraries\IngatSaya;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Pemakaian di route: 'auth' (wajib login) atau 'auth:admin', 'auth:operator' (wajib peran tertentu).
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        helper('auth');

        if (! session()->get('isLoggedIn')) {
            $alihkan = redirect()->to('/login')->with('info', 'Silakan masuk dulu untuk membuka halaman itu.');

            // RememberFilter (global) sudah jalan lebih dulu. Bila cookie masih ada tetapi sesi
            // tetap kosong, cookie itu palsu atau kedaluwarsa, jadi ikut dihapus di redirect ini.
            if ($request->getCookie(IngatSaya::NAMA) !== null) {
                $alihkan->deleteCookie(IngatSaya::NAMA);
            }

            return $alihkan;
        }

        if (! empty($arguments) && ! in_array(session()->get('role'), $arguments, true)) {
            return redirect()->to(beranda_peran(session()->get('role')))
                ->with('galat_halaman', 'Kamu tidak punya akses ke halaman itu.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
