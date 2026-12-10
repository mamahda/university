<?php

namespace App\Controllers;

class HomeController extends BaseController
{
    public function index()
    {
        $data = [
            'title'    => 'ShopEase: toko online tas, sepatu, dan aksesori',
            'halaman'  => 'home',
            'unggulan' => array_slice($this->daftarProduk(), 0, 4),
        ];

        return view('frontend/home', $data);
    }

    public function about()
    {
        $data = [
            'title'   => 'Tentang ShopEase: toko online dari Surabaya',
            'halaman' => 'about',
        ];

        return view('frontend/about', $data);
    }

    public function contact()
    {
        $data = [
            'title'   => 'Kontak ShopEase: kirim pertanyaan soal pesanan',
            'halaman' => 'contact',
            'tanpaFlash' => true,
        ];

        return view('frontend/contact', $data);
    }

    public function kirimPesan()
    {
        $aturan = [
            'nama'   => 'required|min_length[3]|max_length[80]',
            'email'  => 'required|valid_email|max_length[100]',
            'subjek' => 'required|min_length[3]|max_length[100]',
            'pesan'  => 'required|min_length[10]|max_length[1000]',
        ];

        $pesanGalat = [
            'nama' => [
                'required'   => 'Tulis nama Anda.',
                'min_length' => 'Nama paling sedikit 3 huruf.',
                'max_length' => 'Nama paling banyak 80 huruf.',
            ],
            'email' => [
                'required'    => 'Tulis alamat email Anda.',
                'valid_email' => 'Tulis alamat email yang memakai tanda @, misalnya nama@mail.com.',
                'max_length'  => 'Email paling banyak 100 karakter.',
            ],
            'subjek' => [
                'required'   => 'Tulis subjek pesan.',
                'min_length' => 'Subjek paling sedikit 3 huruf.',
                'max_length' => 'Subjek paling banyak 100 huruf.',
            ],
            'pesan' => [
                'required'   => 'Tulis isi pesan Anda.',
                'min_length' => 'Pesan paling sedikit 10 karakter.',
                'max_length' => 'Pesan paling banyak 1000 karakter.',
            ],
        ];

        if (! $this->validate($aturan, $pesanGalat)) {
            return redirect()->to('contact')->withInput()->with('galat', $this->validator->getErrors());
        }

        $isian = $this->validator->getValidated();

        $folder = WRITEPATH . 'pesan';
        if (! is_dir($folder)) {
            mkdir($folder, 0775, true);
        }

        $baris = json_encode([
            'waktu'  => date('Y-m-d H:i:s'),
            'nama'   => $isian['nama'],
            'email'  => $isian['email'],
            'subjek' => $isian['subjek'],
            'pesan'  => $isian['pesan'],
        ], JSON_UNESCAPED_UNICODE);

        file_put_contents($folder . '/pesan.jsonl', $baris . PHP_EOL, FILE_APPEND | LOCK_EX);

        return redirect()->to('contact')->with('sukses', 'Pesan Anda sudah kami terima. Kami membalas lewat email dalam satu hari kerja.');
    }

    public function produk()
    {
        $data = [
            'title'   => 'Produk ShopEase: tas, sepatu, dan aksesori',
            'halaman' => 'produk',
            'produk'  => $this->daftarProduk(),
        ];

        return view('frontend/produk', $data);
    }

    /**
     * Data produk sementara, sebelum ada database.
     *
     * @return list<array{nama: string, kategori: string, harga: int, foto: string, alt: string}>
     */
    private function daftarProduk(): array
    {
        return [
            ['nama' => 'Sepatu kanvas biru dongker', 'kategori' => 'Sepatu', 'harga' => 289000, 'foto' => 'photo-f136705381', 'alt' => 'Sepatu kanvas biru dongker bersol krem'],
            ['nama' => 'Ransel kanvas tali kulit', 'kategori' => 'Tas', 'harga' => 349000, 'foto' => 'photo-f64401762', 'alt' => 'Ransel kanvas hijau zaitun dengan tali kulit cokelat'],
            ['nama' => 'Jam tangan putih minimalis', 'kategori' => 'Aksesori', 'harga' => 459000, 'foto' => 'photo-f93055850', 'alt' => 'Jam tangan berpelat putih dengan rantai baja'],
            ['nama' => 'Kacamata hitam aviator', 'kategori' => 'Aksesori', 'harga' => 219000, 'foto' => 'photo-f91637390', 'alt' => 'Kacamata hitam model aviator di atas kotaknya'],
            ['nama' => 'Keyboard mekanik 87 tombol', 'kategori' => 'Elektronik', 'harga' => 529000, 'foto' => 'photo-f76853225', 'alt' => 'Keyboard mekanik 87 tombol dengan lampu warna-warni'],
            ['nama' => 'Dompet kulit lipat dua', 'kategori' => 'Aksesori', 'harga' => 169000, 'foto' => 'photo-f201958751', 'alt' => 'Dompet kulit hitam lipat dua berisi kartu'],
            ['nama' => 'Headphone over-ear hitam', 'kategori' => 'Elektronik', 'harga' => 399000, 'foto' => 'photo-f61803610', 'alt' => 'Headphone over-ear hitam di atas meja kayu'],
            ['nama' => 'Cangkir keramik putih', 'kategori' => 'Rumah', 'harga' => 59000, 'foto' => 'photo-f99399002', 'alt' => 'Cangkir keramik putih berisi kopi di antara biji kopi'],
        ];
    }
}
