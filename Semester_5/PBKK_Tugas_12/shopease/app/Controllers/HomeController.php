<?php

namespace App\Controllers;

class HomeController extends BaseController
{
    public function index()
    {
        $data = [
            'title'    => 'ShopEase: toko online tas, sepatu, dan aksesori',
            'halaman'  => 'home',
            'unggulan' => (new \App\Models\ProductModel())->filtered(['status' => 'tersedia'])->findAll(4),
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

}
