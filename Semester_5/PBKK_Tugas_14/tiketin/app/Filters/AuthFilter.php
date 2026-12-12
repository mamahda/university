<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Halaman yang butuh login. Akun yang dinonaktifkan admin langsung dikeluarkan. */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $u = session('user');
        if (! $u) {
            session()->set('intended', current_url() . ($request->getUri()->getQuery() ? '?' . $request->getUri()->getQuery() : ''));

            return redirect()->to('/login')->with('error', 'Masuk dulu untuk melanjutkan.');
        }
        $row = db_connect()->table('users')->select('status')->where('id', $u['id'])->where('deleted_at', null)->get()->getRowArray();
        if (! $row || $row['status'] !== 'active') {
            session()->destroy();

            return redirect()->to('/login')->with('error', 'Akun Anda tidak aktif.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
