<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ProductModel;

class CategoryController extends BaseController
{
    public function index()
    {
        return view('admin/categories/index', [
            'title'    => 'Kategori | Dashboard ShopEase',
            'halaman'  => 'categories',
            'kategori' => (new CategoryModel())->withCounts(),
        ]);
    }

    public function create()
    {
        return $this->form();
    }

    public function edit(int $id)
    {
        $item = (new CategoryModel())->find($id);
        if (! $item) {
            return redirect()->to('admin/categories')->with('galat_halaman', 'Kategori itu tidak ditemukan.');
        }

        return $this->form($item);
    }

    public function store()
    {
        return $this->simpan(null);
    }

    public function update(int $id)
    {
        if (! (new CategoryModel())->find($id)) {
            return redirect()->to('admin/categories')->with('galat_halaman', 'Kategori itu tidak ditemukan.');
        }

        return $this->simpan($id);
    }

    public function delete(int $id)
    {
        $m    = new CategoryModel();
        $item = $m->find($id);
        if (! $item) {
            return redirect()->to('admin/categories')->with('galat_halaman', 'Kategori itu tidak ditemukan.');
        }

        // Diperiksa di aplikasi dulu supaya pesannya jelas; foreign key RESTRICT tetap menjaga di database.
        $dipakai = (new ProductModel())->where('id_category', $id)->countAllResults();
        if ($dipakai > 0) {
            return redirect()->to('admin/categories')->with('galat_halaman', 'Kategori ' . $item['name'] . ' masih dipakai ' . $dipakai . ' produk. Pindahkan atau hapus produknya terlebih dahulu.');
        }

        $m->delete($id);

        return redirect()->to('admin/categories')->with('sukses', 'Kategori ' . $item['name'] . ' sudah dihapus.');
    }

    private function form(?array $item = null)
    {
        return view('admin/categories/form', [
            'title'   => ($item ? 'Ubah kategori' : 'Tambah kategori') . ' | Dashboard ShopEase',
            'halaman' => 'categories',
            'item'    => $item,
            'galat'   => session('galat') ?? [],
        ]);
    }

    private function simpan(?int $id)
    {
        // is_unique dengan pengecualian ID: mengubah kategori tanpa mengganti namanya tetap boleh.
        $unik  = 'is_unique[categories.name' . ($id ? ',id_category,' . $id : '') . ']';
        $rules = [
            'name'        => 'required|min_length[3]|max_length[100]|' . $unik,
            'description' => 'permit_empty|max_length[1000]',
        ];
        $messages = [
            'name' => [
                'required'   => 'Tulis nama kategori.',
                'min_length' => 'Nama kategori paling sedikit 3 huruf.',
                'max_length' => 'Nama kategori paling banyak 100 huruf.',
                'is_unique'  => 'Nama kategori itu sudah dipakai. Pilih nama lain.',
            ],
            'description' => ['max_length' => 'Deskripsi paling banyak 1000 karakter.'],
        ];

        $post = $this->request->getPost(array_keys($rules));
        $post['name'] = trim((string) ($post['name'] ?? ''));

        if (! $this->validateData($post, $rules, $messages)) {
            return redirect()->to($id ? 'admin/categories/edit/' . $id : 'admin/categories/create')
                ->withInput()->with('galat', $this->validator->getErrors());
        }

        $m    = new CategoryModel();
        $data = $this->validator->getValidated();
        $data['slug'] = $m->slugUnik($data['name'], $id);

        if ($id) {
            $m->update($id, $data);
            $pesan = 'Kategori ' . $data['name'] . ' sudah diperbarui.';
        } else {
            $m->insert($data);
            $pesan = 'Kategori ' . $data['name'] . ' sudah ditambahkan.';
        }

        return redirect()->to('admin/categories')->with('sukses', $pesan);
    }
}
