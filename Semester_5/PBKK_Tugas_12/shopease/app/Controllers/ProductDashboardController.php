<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ProductModel;

class ProductDashboardController extends BaseController
{
    public function index()
    {
        $produk = new ProductModel();

        return view('admin/dashboard/products', [
            'title'    => 'Dashboard produk | ShopEase',
            'halaman'  => 'dashboard',
            'r'        => $produk->ringkasan(),
            'jmlKat'   => (new CategoryModel())->countAllResults(),
            'perKat'   => (new CategoryModel())->withCounts(),
            'terbaru'  => $produk->filtered([])->findAll(5),
        ]);
    }
}
