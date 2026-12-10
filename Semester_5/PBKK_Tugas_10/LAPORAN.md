# ShopEase!: Praktikum RCV (Tugas 10 PBKK)

Nama: Gilbran Mahdavikia Raja  
NRP: 5025241134  
Kelas: PBKK C

## ShopEase!

ShopEase adalah aplikasi toko online fiktif untuk praktikum Routing, Controller, dan View di mata kuliah Pemrograman Berbasis Kerangka Kerja. Yang dibangun baru halaman depan tokonya, belum toko lengkap dengan keranjang atau pembayaran. Tujuannya melatih alur CodeIgniter 4: URL dicocokkan oleh Route, ditangani Controller, lalu ditampilkan lewat View.

Tampilan dibangun ulang dengan bantuan **taste skill** (tasteskill 2.5.1, skill desain frontend untuk Claude Code). Skill ini tidak memilih gaya berdasarkan selera, tetapi membagikan (deal) pilihan dari daftar yang sudah disiapkan untuk jenis usahanya:

| Bagian | Hasil deal taste skill |
| --- | --- |
| Jenis halaman | product (toko yang menjual barang fisik) |
| Palet | white-signal-red: latar putih, tinta #0a0a0a, aksen merah #d92b21 |
| Huruf | Fraunces untuk judul, Figtree untuk teks |
| Hero | product: judul di kiri, lead dan tombol di kanan, foto produk selebar layar di bawahnya |
| Tombol, sudut | solid, radius soft (8/12/20 px) |
| Logo | mark ring (lingkaran bercincin merah) |
| Momen | word-highlight: kalimat besar yang menyala kata demi kata saat digulir |
| Penutup, footer | close-type di latar gelap, footer-columns |

Foto produk adalah foto pengganti (stand-in) berlisensi CC dari Wikimedia Commons dan Unsplash, dicari dengan `photos.mjs search` milik taste skill. Teks setiap halaman diperiksa dengan `copy-lint.mjs` dari skill yang sama: 0 FAIL di keempat halaman.

### Langkah 1. Siapkan proyek dan jalankan server

- Proyek dibuat dengan `composer create-project codeigniter4/appstarter shopease`, lalu framework dipakai di versi 4.7.7. Controller `Home` dan view `welcome_message` bawaan dihapus karena halaman awalnya dibuat sendiri.
- Mode pengembangan dan alamat dasar diatur di `.env`. Di `App.php`, `indexPage` dikosongkan supaya URL tanpa `index.php`, dan zona waktu diisi `Asia/Jakarta`.

```
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8080/'
```

- CodeIgniter 4 butuh ekstensi `intl`. Di XAMPP ekstensi ini masih dikomentari, jadi proyek membawa salinan `php.ini` di folder `.php` dengan `extension=intl` aktif.
- Server dijalankan dari folder proyek dengan `php spark serve`, lalu dibuka di http://localhost:8080.

```powershell
$env:PHPRC = "$PWD\.php"
C:\xampp\php\php.exe spark serve
```

### Langkah 2. Buat HomeController

- `HomeController` mewarisi `BaseController`. Method `index()` menyiapkan data (judul halaman, penanda menu aktif, empat produk unggulan) dan mengirimnya ke view `frontend/home`.
- `BaseController` memuat helper `form`, `url`, dan `shop`. Helper `shop` buatan sendiri berisi `rupiah()`, `aset()`, dan `menu_aktif()`.

```php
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
```

```php
function rupiah(int|float $angka): string
{
    return 'Rp' . number_format($angka, 0, ',', '.');
}

function menu_aktif(string $menu, ?string $halaman): string
{
    return $menu === $halaman ? ' active' : '';
}
```

### Langkah 3. Daftarkan route

- Satu baris per URL. Auto routing mati (bawaan CI4), jadi alamat yang tidak didaftarkan, seperti `/home/index`, otomatis 404.

```php
$routes->get('/', 'HomeController::index');
$routes->get('about', 'HomeController::about');
$routes->get('contact', 'HomeController::contact');
$routes->post('contact', 'HomeController::kirimPesan');
$routes->get('produk', 'HomeController::produk');
```

- Hasilnya diperiksa dengan `php spark routes`.

![Daftar route dari php spark routes](screenshots/02-routes.png)

### Langkah 4. Buat view Home dengan Bootstrap

- Agar navbar dan footer tidak disalin ke tiap halaman, kerangkanya ada di `layouts/main.php`. Setiap halaman memakai `extend` dan mengisi bagian `konten`.
- Menu yang sedang dibuka diberi kelas `active` oleh `menu_aktif()`, dengan `$halaman` dari controller. Menu aktif ditandai garis merah 2 px di bawahnya.

```php
<li class="nav-item"><a class="nav-link<?= menu_aktif('home', $halaman) ?>" href="<?= base_url() ?>">Home</a></li>
<li class="nav-item"><a class="nav-link<?= menu_aktif('about', $halaman) ?>" href="<?= base_url('about') ?>">About</a></li>
<li class="nav-item"><a class="nav-link<?= menu_aktif('contact', $halaman) ?>" href="<?= base_url('contact') ?>">Contact</a></li>
```

- View Home berisi sapaan, judul yang menyebut apa yang dijual, tombol Lihat Produk, foto produk besar, bagian Mudah, Aman, Nyaman, produk pilihan, kalimat yang menyala per kata, dan ajakan di bagian bawah.

```php
<?= $this->extend('layouts/main') ?>

<?= $this->section('konten') ?>
<p class="se-pill">Selamat datang di ShopEase</p>
<h1 class="se-h1">Toko online tas, sepatu, dan aksesori</h1>
<a href="<?= base_url('produk') ?>" class="btn btn-shop btn-lg">Lihat produk</a>
```

![Halaman Home di http://localhost:8080/](screenshots/01-home.png)

## Tugas

### Tugas 1. Halaman About

- Route `about` dilayani `HomeController::about()`, yang mengirim judul dan penanda menu ke view `frontend/about`.
- Isinya cerita singkat toko dengan foto, panel janji merek di latar gelap, dan empat pegangan: harga jujur, kemasan rapi, retur 7 hari, dan dibalas manusia.

```php
public function about()
{
    $data = [
        'title'   => 'Tentang ShopEase: toko online dari Surabaya',
        'halaman' => 'about',
    ];

    return view('frontend/about', $data);
}
```

![Halaman About di /about](screenshots/03-about.png)

### Tugas 2. Halaman Contact

- Sisi kiri memuat email, telepon, alamat, dan jam layanan. Sisi kanan formulir nama, email, subjek, dan pesan.
- `contact()` menampilkan halaman, sedangkan `kirimPesan()` (route POST) memvalidasi isian. Jika gagal, pengguna diarahkan kembali dengan isian lama (`withInput()`) dan pesan galat per kolom dalam bahasa Indonesia. Jika lolos, pesan disimpan ke `writable/pesan/pesan.jsonl` dan muncul pesan sukses satu kali (flashdata).

```php
$aturan = [
    'nama'   => 'required|min_length[3]|max_length[80]',
    'email'  => 'required|valid_email|max_length[100]',
    'subjek' => 'required|min_length[3]|max_length[100]',
    'pesan'  => 'required|min_length[10]|max_length[1000]',
];

if (! $this->validate($aturan, $pesanGalat)) {
    return redirect()->to('contact')->withInput()->with('galat', $this->validator->getErrors());
}
```

- Filter `csrf` diaktifkan global di `Config/Filters.php` dan formulir memakai `csrf_field()`, jadi POST tanpa token ditolak dengan status 403. Isian lama dibaca dengan `old()`, yang sudah meng-escape HTML, jadi tidak dibungkus `esc()` lagi. Kolom yang gagal diberi `aria-invalid` dan pesannya dihubungkan lewat `aria-describedby`.

![Halaman Contact di /contact](screenshots/04-contact.png)

![Validasi gagal: kolom bermasalah bertanda merah dengan pesan masing-masing, isian lama tetap ada](screenshots/05-contact-validasi.png)

![Pesan terkirim: notifikasi sukses muncul dan formulir kosong kembali](screenshots/06-contact-sukses.png)

### Tugas 3. Layout Bootstrap 5 dan responsif

- Bootstrap 5.3.3, Bootstrap Icons, dan font Fraunces serta Figtree tersimpan lokal di `public/assets`, jadi halaman berjalan tanpa internet.
- Tata letak memakai grid `row` dan `col-*`: kartu produk `col-6 col-lg-3`, dua kolom di Contact (`col-lg-5` dan `col-lg-6 offset-lg-1`), dan navbar yang melipat jadi tombol menu layar penuh di bawah 992 px.
- Warna, huruf, dan radius dari hasil deal taste skill ditulis sebagai variabel CSS di `shopease.css`, dan variabel Bootstrap (`--bs-btn-bg`, `--bs-body-font-family`, dan lainnya) diarahkan ke variabel itu.
- Gerak kecil mengikuti aturan taste skill: kartu naik 2 px dan fotonya membesar 1,03 kali saat disorot, tombol naik saat disorot dan menekan saat diklik, hero masuk sekali saat halaman dimuat. Semua gerak berhenti bila sistem meminta `prefers-reduced-motion`.
- Diuji pada lebar 375 dan 1440 px di semua halaman, dan tidak ada gulir horizontal.

![Tampilan di HP: Home, menu terbuka, About, Contact, dan Produk](screenshots/09-mobile.png)

### Tambahan. Produk dan halaman 404

- Tombol Lihat Produk mengarah ke `/produk`. Kartu produk dibuat satu kali di potongan view `_kartu_produk.php`, lalu dipakai Home dan Produk lewat `view()`. Harga diformat helper `rupiah()`.
- Halaman 404 diganti tampilan ShopEase di `errors/html/error_404.php`, dengan tombol kembali ke Home.

```php
<?php foreach ($produk as $p): ?>
    <div class="col-6 col-lg-3">
        <?= view('frontend/_kartu_produk', ['p' => $p]) ?>
    </div>
<?php endforeach ?>
```

![Halaman Produk di /produk](screenshots/07-produk.png)

![Halaman 404 untuk alamat yang tidak terdaftar](screenshots/08-404.png)

## Struktur file

```
shopease/
├── .env
├── .php/php.ini                      (php.ini XAMPP dengan intl aktif)
├── app/
│   ├── Config/Routes.php
│   ├── Controllers/HomeController.php
│   ├── Helpers/shop_helper.php
│   └── Views/
│       ├── layouts/main.php
│       ├── frontend/home.php, about.php, contact.php, produk.php, _kartu_produk.php
│       └── errors/html/error_404.php
└── public/assets/
    ├── css/shopease.css, js/shopease.js
    ├── fonts/, img/, vendor/bootstrap, vendor/bootstrap-icons
    └── favicon.svg
```
