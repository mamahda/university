<?php

namespace App\Controllers;

use App\Models\UserModel;

class OperatorController extends BaseController
{
    public function index()
    {
        $model  = new UserModel();
        $jumlah = $model->jumlahPerPeran();

        // Operator melayani pelanggan, jadi yang tampil hanya akun customer tanpa data peran lain.
        return view('dashboard/operator', [
            'title'     => 'Dashboard operator | ShopEase',
            'halaman'   => 'operator',
            'customer'  => $jumlah['customer'],
            'pelanggan' => $model->terbaru(8, 'customer'),
        ]);
    }
}
