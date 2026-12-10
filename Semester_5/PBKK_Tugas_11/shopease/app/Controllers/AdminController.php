<?php

namespace App\Controllers;

use App\Models\UserModel;

class AdminController extends BaseController
{
    public function index()
    {
        $model  = new UserModel();
        $jumlah = $model->jumlahPerPeran();

        return view('dashboard/admin', [
            'title'    => 'Dashboard admin | ShopEase',
            'halaman'  => 'admin',
            'jumlah'   => $jumlah,
            'total'    => array_sum($jumlah),
            'pengguna' => $model->terbaru(8),
        ]);
    }
}
