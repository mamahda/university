<?php

namespace App\Controllers;

use App\Models\ProductModel;

class InventoryController extends BaseController
{
    public const TABS = ['all' => 'Semua', 'low' => 'Stok rendah', 'empty' => 'Habis'];

    public function index()
    {
        $tab = (string) $this->request->getGet('tab');
        $tab = array_key_exists($tab, self::TABS) ? $tab : 'all';

        $m = new ProductModel();
        $m->select('products.id_product, products.name, products.slug, products.stock, products.status, categories.name AS category_name')
            ->join('categories', 'categories.id_category = products.id_category');
        if ($tab === 'low') {
            $m->where('stock >', 0)->where('stock <=', 5);
        }
        if ($tab === 'empty') {
            $m->where('stock', 0);
        }

        $jumlah = (new ProductModel())->select('COUNT(*) AS all_, COALESCE(SUM(stock BETWEEN 1 AND 5),0) AS low, COALESCE(SUM(stock = 0),0) AS empty_')->first();

        return view('admin/inventory/index', [
            'title'   => 'Inventori | Dashboard ShopEase',
            'halaman' => 'inventory',
            'tab'     => $tab,
            'jumlah'  => ['all' => (int) $jumlah['all_'], 'low' => (int) $jumlah['low'], 'empty' => (int) $jumlah['empty_']],
            'produk'  => $m->orderBy('stock', 'ASC')->orderBy('products.name', 'ASC')->findAll(),
            'galat'   => session('galat') ?? [],
        ]);
    }

    public function update(int $id)
    {
        $tab  = (string) $this->request->getPost('tab');
        // Tujuan redirect hanya dari daftar tab yang dikenal, bukan alamat kiriman pengguna.
        $balik = 'admin/inventory' . (array_key_exists($tab, self::TABS) && $tab !== 'all' ? '?tab=' . $tab : '');

        $m    = new ProductModel();
        $item = $m->find($id);
        if (! $item) {
            return redirect()->to($balik)->with('galat_halaman', 'Produk itu tidak ditemukan.');
        }

        $data = ['stock' => trim((string) $this->request->getPost('stock'))];
        if (! $this->validateData($data, ['stock' => 'required|is_natural|less_than[1000000]'], [
            'stock' => [
                'required'   => 'Tulis jumlah stok baru.',
                'is_natural' => 'Stok berupa bilangan bulat 0 atau lebih.',
                'less_than'  => 'Stok paling banyak 999999.',
            ],
        ])) {
            return redirect()->to($balik)->with('galat', [$id => $this->validator->getError('stock')])
                ->with('galat_halaman', 'Stok ' . $item['name'] . ' belum diubah: ' . $this->validator->getError('stock'));
        }

        $m->update($id, ['stock' => (int) $data['stock']]);

        return redirect()->to($balik)->with('sukses', 'Stok ' . $item['name'] . ' diubah dari ' . $item['stock'] . ' menjadi ' . (int) $data['stock'] . '.');
    }
}
