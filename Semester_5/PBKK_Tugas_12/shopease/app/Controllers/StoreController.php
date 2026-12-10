<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ProductImageModel;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Etalase publik: daftar produk dari database dan halaman detail per slug.
 */
class StoreController extends BaseController
{
    public function index()
    {
        $filter = [
            'q'        => (string) $this->request->getGet('q'),
            'kategori' => (string) $this->request->getGet('kategori'),
        ];
        $m = new ProductModel();

        return view('frontend/produk', [
            'title'    => 'Produk ShopEase: tas, sepatu, dan aksesori',
            'halaman'  => 'produk',
            'produk'   => $m->filtered($filter)->paginate(12),
            'pager'    => $m->pager,
            'filter'   => $filter,
            'kategori' => (new CategoryModel())->withCounts(),
        ]);
    }

    public function show(string $slug)
    {
        $m    = new ProductModel();
        $item = $m->select('products.*, categories.name AS category_name')
            ->join('categories', 'categories.id_category = products.id_category')
            ->where('products.slug', $slug)->first();
        if (! $item) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('frontend/produk_detail', [
            'title'   => $item['name'] . ' | ShopEase',
            'halaman' => 'produk',
            'item'    => $item,
            'gambar'  => (new ProductImageModel())->forProduct((int) $item['id_product']),
            'lain'    => (new ProductModel())->filtered(['kategori' => $item['id_category'], 'status' => 'tersedia'])
                ->where('products.id_product !=', $item['id_product'])->findAll(4),
        ]);
    }
}
