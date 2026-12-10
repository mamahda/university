<?php

namespace App\Controllers;

use App\Libraries\ProductUpload;
use App\Models\CategoryModel;
use App\Models\ProductImageModel;
use App\Models\ProductModel;
use Throwable;

class ProductController extends BaseController
{
    public const PER_PAGE = 8;

    public function index()
    {
        $filter = [
            'q'        => (string) $this->request->getGet('q'),
            'kategori' => (string) $this->request->getGet('kategori'),
            'status'   => (string) $this->request->getGet('status'),
        ];
        $model = new ProductModel();

        return view('admin/products/index', [
            'title'     => 'Produk | Dashboard ShopEase',
            'halaman'   => 'products',
            'produk'    => $model->filtered($filter)->paginate(self::PER_PAGE),
            'pager'     => $model->pager,
            'filter'    => $filter,
            'kategori'  => (new CategoryModel())->orderBy('name')->findAll(),
        ]);
    }

    public function create()
    {
        return $this->form();
    }

    public function edit(int $id)
    {
        $item = (new ProductModel())->find($id);
        if (! $item) {
            return $this->tidakAda();
        }

        return $this->form($item);
    }

    public function store()
    {
        return $this->simpan(null);
    }

    public function update(int $id)
    {
        if (! (new ProductModel())->find($id)) {
            return $this->tidakAda();
        }

        return $this->simpan($id);
    }

    public function show(int $id)
    {
        $item = (new ProductModel())->detail($id);
        if (! $item) {
            return $this->tidakAda();
        }

        return view('admin/products/show', [
            'title'   => $item['name'] . ' | Dashboard ShopEase',
            'halaman' => 'products',
            'item'    => $item,
            'gambar'  => (new ProductImageModel())->forProduct($id),
        ]);
    }

    public function delete(int $id)
    {
        $m    = new ProductModel();
        $item = $m->find($id);
        if (! $item) {
            return $this->tidakAda();
        }

        $berkas = array_column((new ProductImageModel())->where('id_product', $id)->findAll(), 'image');
        // Baris product_images ikut terhapus lewat ON DELETE CASCADE.
        $m->delete($id);
        (new ProductUpload())->delete($berkas);

        return redirect()->to('admin/products')->with('sukses', 'Produk ' . $item['name'] . ' dan ' . count($berkas) . ' gambarnya sudah dihapus.');
    }

    public function setPrimary(int $idImage)
    {
        $im    = new ProductImageModel();
        $image = $im->find($idImage);
        if (! $image) {
            return $this->tidakAda();
        }

        $db = db_connect();
        $db->transStart();
        $im->setPrimary($image);
        $db->transComplete();

        return redirect()->to('admin/products/detail/' . $image['id_product'])->with('sukses', 'Gambar utama sudah diganti.');
    }

    public function deleteImage(int $idImage)
    {
        $im    = new ProductImageModel();
        $image = $im->find($idImage);
        if (! $image) {
            return $this->tidakAda();
        }

        $db = db_connect();
        $db->transStart();
        $im->delete($idImage);
        $im->ensurePrimary((int) $image['id_product']);
        $db->transComplete();

        if ($db->transStatus()) {
            (new ProductUpload())->delete([$image['image']]);
        }

        return redirect()->to('admin/products/detail/' . $image['id_product'])->with('sukses', 'Gambar sudah dihapus.');
    }

    // ------------------------------------------------------------------

    private function form(?array $item = null)
    {
        return view('admin/products/form', [
            'title'    => ($item ? 'Ubah produk' : 'Tambah produk') . ' | Dashboard ShopEase',
            'halaman'  => 'products',
            'item'     => $item,
            'kategori' => (new CategoryModel())->orderBy('name')->findAll(),
            'gambar'   => $item ? (new ProductImageModel())->forProduct((int) $item['id_product']) : [],
            'galat'    => session('galat') ?? [],
        ]);
    }

    private function simpan(?int $id)
    {
        $rules = [
            'id_category' => 'required|is_natural_no_zero|is_not_unique[categories.id_category]',
            'name'        => 'required|min_length[3]|max_length[150]',
            'description' => 'permit_empty|max_length[5000]',
            'price'       => 'required|decimal|greater_than_equal_to[0]|less_than[10000000000]',
            'stock'       => 'required|is_natural|less_than[1000000]',
            'status'      => 'required|in_list[tersedia,tidak_tersedia]',
        ];
        $messages = [
            'id_category' => [
                'required'           => 'Pilih kategori produk.',
                'is_natural_no_zero' => 'Pilih kategori produk.',
                'is_not_unique'      => 'Kategori itu tidak ada. Pilih dari daftar.',
            ],
            'name' => [
                'required'   => 'Tulis nama produk.',
                'min_length' => 'Nama produk paling sedikit 3 huruf.',
                'max_length' => 'Nama produk paling banyak 150 huruf.',
            ],
            'description' => ['max_length' => 'Deskripsi paling banyak 5000 karakter.'],
            'price' => [
                'required'              => 'Tulis harga produk.',
                'decimal'               => 'Harga ditulis dengan angka saja, misalnya 475000.',
                'greater_than_equal_to' => 'Harga tidak boleh negatif.',
                'less_than'             => 'Harga terlalu besar.',
            ],
            'stock' => [
                'required'   => 'Tulis jumlah stok. Isi 0 bila barang habis.',
                'is_natural' => 'Stok berupa bilangan bulat 0 atau lebih.',
                'less_than'  => 'Stok paling banyak 999999.',
            ],
            'status' => [
                'required' => 'Pilih status produk.',
                'in_list'  => 'Status harus Tersedia atau Tidak tersedia.',
            ],
        ];

        $baru  = $id === null;
        $balik = $id ? 'admin/products/edit/' . $id : 'admin/products/create';
        $post  = $this->request->getPost(array_keys($rules));
        $post['price'] = str_replace([' ', '.'], '', (string) ($post['price'] ?? ''));

        if (! $this->validateData($post, $rules, $messages)) {
            return redirect()->to($balik)->withInput()->with('galat', $this->validator->getErrors());
        }

        $u     = new ProductUpload();
        $im    = new ProductImageModel();
        $files = ProductUpload::chosen($this->request->getFileMultiple('images'));
        $ada   = $id ? $im->where('id_product', $id)->countAllResults() : 0;

        if ($pesan = $u->check($files, $ada)) {
            return redirect()->to($balik)->withInput()->with('galat', ['images' => $pesan]);
        }

        $data  = $this->validator->getValidated();
        $m     = new ProductModel();
        $db    = db_connect();
        $saved = [];

        $db->transBegin();
        try {
            $data['slug'] = $m->slugUnik($data['name'], $id);
            if ($id) {
                $m->update($id, $data);
            } else {
                $id = (int) $m->insert($data, true);
            }

            $u->save($files, $saved);
            foreach ($saved as $name) {
                $im->insert(['id_product' => $id, 'image' => $name, 'is_primary' => 0]);
            }
            $im->ensurePrimary($id);

            if (! $db->transStatus()) {
                throw new \RuntimeException('Transaksi produk gagal.');
            }
            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();
            $u->delete($saved);
            log_message('error', 'Simpan produk gagal: {msg}', ['msg' => $e->getMessage()]);

            return redirect()->to($balik)->withInput()->with('galat', ['umum' => 'Produk belum tersimpan karena ada masalah di server. Coba simpan lagi.']);
        }

        $kata = $baru ? 'ditambahkan' : 'diperbarui';

        return redirect()->to('admin/products')->with('sukses', 'Produk ' . $data['name'] . ' sudah ' . $kata . (count($saved) ? ' bersama ' . count($saved) . ' gambar.' : '.'));
    }

    private function tidakAda()
    {
        return redirect()->to('admin/products')->with('galat_halaman', 'Produk atau gambar itu tidak ditemukan.');
    }
}
