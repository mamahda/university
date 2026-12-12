# Implementasi (CodeIgniter 3) - Dokumentasi Latihan 1 dan 2

Nama: Gilbran Mahdavikia Raja
NRP: 5025241134
Kelas: PBKK C

| Proyek | Soal | Isi | Peran |
|---|---|---|---|
| `biodata` | Latihan 1, sub 1 sampai 7 | Welcome, About, Contact, template admin, CRUD mahasiswa, upload foto, login | admin, user |
| `siakad` | Latihan 2, soal 1 | Sistem informasi akademik: data master, KRS, jadwal, nilai, KHS | admin, dosen, mahasiswa |
| `tokoonline` | Latihan 2, soal 2 | Toko online “Lapak Kampus”: katalog, keranjang, checkout, pesanan | admin, pelanggan |

## 0. Deploy

Ketiga proyek memakai CodeIgniter 3.1.13 dan dijalankan dengan Docker: satu kontainer `php:8.2-apache` (mod_rewrite dan `AllowOverride All` aktif) dan satu kontainer MariaDB 10. Folder `database/` dipasang ke `docker-entrypoint-initdb.d`, sehingga skema dan data awal ketiga basis data dibuat otomatis saat kontainer pertama kali dinyalakan.

```bash
docker compose up -d --build
# reset data ke kondisi awal
docker compose down -v && docker compose up -d
```

- `http://localhost/biodata/`, `http://localhost/siakad/`, `http://localhost/tokoonline/`
- Basis data: `biodata_db`, `siakad_db`, `tokoonline_db` (user `pbkk` / `pbkk`, port host 3307).
- Tiap proyek punya `.htaccess` yang mengarahkan permintaan ke `index.php`, nama cookie sesi sendiri (`biodata_session`, dan seterusnya), dan CSRF aktif.
- CodeIgniter 3.1.13 memunculkan notice *dynamic property* di PHP 8.2, jadi `index.php` menyembunyikan `E_DEPRECATED` saja.
- Pesan validasi dan unggahan berbahasa Indonesia lewat `application/language/english/*_lang.php`, tanpa mengubah folder `system`.

## 1. Latihan 1: Biodata

URL awal `http://localhost/biodata/`. Akun uji: `admin` / `admin123` (boleh semua) dan `user` / `user123` (tanpa hapus).

### Sub 1. Instalasi, konfigurasi, dan halaman Welcome

- CodeIgniter diletakkan di `htdocs/biodata` (di kontainer: `/var/www/html/biodata`). `.htaccess` mengarahkan semua permintaan ke `index.php`, sehingga URL tanpa `index.php`.
- `config.php` mengisi `base_url`, `autoload.php` memuat library (`database`, `session`, `form_validation`) dan helper (`url`, `form`), `database.php` menyambung ke `biodata_db`.
- `config/profil.php` menyimpan data diri di satu tempat dan otomatis tampil di Welcome, About, Contact, dan footer.

![Welcome di /welcome: sapaan, monogram, fakta singkat, dan tombol Masuk.](screenshots/b01-welcome.png)

### Sub 2. Router dan controller

- Controller `Pages` punya `about()` dan `contact()`, keduanya lewat satu method privat `_tampil()` agar pola header, isi, footer tidak diulang.
- Route diatur di `config/routes.php`, dan URL yang tidak terdaftar menampilkan halaman 404 buatan sendiri (`views/errors/html/error_404.php`).

```php
$route['default_controller'] = 'auth';
$route['about']   = 'pages/about';
$route['contact'] = 'pages/contact';
```

![About di /about, dilayani Pages::about.](screenshots/b02-about.png)

![URL yang tidak terdaftar menampilkan halaman 404.](screenshots/b03-404.png)

### Sub 3. View dengan Bootstrap

- Halaman publik memakai Bootstrap 4.6 (grid, utilitas spasi) lewat `templates/public_header.php` dan `public_footer.php`.
- Responsif: di layar HP navigasi dan grid menyusun ulang tanpa gulir horizontal.

![Contact dengan grid Bootstrap.](screenshots/b04-contact.png)

![Halaman publik di HP: Welcome, About, Contact, Login.](screenshots/b05-hp-publik.png)

### Sub 4. Template admin (SB Admin 2)

- SB Admin 2 dipakai sebagai rangka (sidebar, topbar, dropdown), dan halaman dirakit dari lima potongan: `header`, `sidebar`, `topbar`, isi, `footer` lewat `MY_Controller::render()`.
- Dashboard menampilkan total mahasiswa, jumlah jurusan, jumlah yang sudah berfoto, rincian per jurusan, dan mahasiswa terbaru dari query di `Mahasiswa_model`.

![Dashboard admin.](screenshots/b06-dashboard.png)

![Halaman admin di HP: Dashboard, menu terbuka, Data mahasiswa, Tambah mahasiswa.](screenshots/b07-hp-admin.png)

### Sub 5. Model dan CRUD

- Tabel `mahasiswa` berisi `nrp` (unik), `nama`, `jurusan`, `email`, dan `foto`. `Mahasiswa_model` menyediakan `get_all`, `get_by_id`, `insert`, `update`, `delete`, dan beberapa query ringkasan.
- Validasi: NRP wajib dan unik (saat ubah, NRP sendiri tidak dianggap duplikat lewat `callback_nrp_unik`), nama wajib, jurusan harus salah satu pilihan (`in_list`), email opsional tetapi valid. Pesan galat tampil per kolom.
- Pencarian di daftar berjalan langsung di browser, dan hapus meminta konfirmasi lewat dialog modal.

![Daftar mahasiswa dengan aksi Ubah dan Hapus.](screenshots/b08-daftar.png)

![Validasi: pesan galat muncul per kolom.](screenshots/b09-validasi.png)

![Dialog konfirmasi sebelum menghapus.](screenshots/b10-konfirmasi-hapus.png)

### Sub 6. Upload foto

- Upload dibatasi ke JPG dan PNG maksimal 2 MB dengan nama file diacak. Pesan galatnya berbahasa Indonesia lewat `language/english/upload_lang.php`, tanpa mengubah folder `system`.
- Foto lama ikut terhapus saat diganti atau saat data dihapus.

```php
$this->load->library('upload', array(
	'upload_path'   => FCPATH.'uploads/foto/',
	'allowed_types' => 'jpg|jpeg|png',
	'max_size'      => 2048,   // KB
	'encrypt_name'  => TRUE,
));
```

![File teks ditolak dengan pesan berbahasa Indonesia.](screenshots/b11-upload-ditolak.png)

![Foto tampil di daftar setelah tersimpan.](screenshots/b12-foto-tersimpan.png)

### Sub 7. Hak akses (login dan peran)

- Login memakai `password_verify`. Pesan untuk kredensial keliru sama, “Username atau password salah”, supaya tidak membocorkan akun mana yang ada. ID sesi diganti setelah login.
- Halaman yang wajib login mewarisi `MY_Controller`. Hapus hanya untuk admin dan diperiksa di server (`hanya_admin()`), jadi membuka `mahasiswa/hapus/ID` sebagai user biasa menghasilkan 403, bukan sekadar tombol yang disembunyikan.

```php
protected function hanya_admin()
{
	if ($this->user['role'] !== 'admin')
	{
		show_error('Hanya admin yang boleh melakukan tindakan ini.', 403, '403 - Akses ditolak');
	}
}
```

![Halaman login.](screenshots/b13-login.png)

![Daftar untuk user biasa: tidak ada tombol Hapus.](screenshots/b14-daftar-user.png)

![User biasa membuka mahasiswa/hapus/1 langsung: 403.](screenshots/b15-hapus-403.png)

## 2. Latihan 2a: SIAKAD

URL awal `http://localhost/siakad/`. Akun uji: `admin` / `admin123`, dosen `0410018801` / `0410018801`, mahasiswa `2021001` / `2021001`.

| Peran | Yang bisa dilakukan |
|---|---|
| Admin | Kelola data mahasiswa, dosen, mata kuliah, serta kelas dan jadwal. Dashboard ringkasan |
| Mahasiswa | Mengisi dan membatalkan KRS, melihat jadwal mingguan, melihat KHS (nilai, IPS, IPK) |
| Dosen | Melihat jadwal mengajar, menginput nilai per kelas |

**Basis data.** Enam tabel: `user`, `mahasiswa`, `dosen`, `mata_kuliah`, `kelas`, dan `krs`. Kelas adalah mata kuliah yang dibuka di satu periode oleh satu dosen. Tabel `krs` menghubungkan mahasiswa dengan kelas sekaligus menyimpan nilainya, sehingga satu baris cukup untuk KRS, jadwal, dan KHS. Akun mahasiswa dan dosen dibuat otomatis saat datanya ditambahkan (username dan password awal = NIM/NIDN).

**Struktur.** `MY_Controller` memeriksa login dan peran lewat properti `$peran` di tiap controller, misalnya `Krs` hanya untuk `mahasiswa` dan `Nilai` hanya untuk `dosen`. Tiga data master (mahasiswa, dosen, mata kuliah) dilayani satu controller `Master` yang membaca deskripsi kolom dan aturan validasi tiap entitas.

**Aturan penting**

- Mengambil kelas di KRS ditolak bila periodenya bukan periode aktif, kelas atau mata kuliah yang sama sudah diambil, kuota penuh, jadwal bentrok, atau total SKS melebihi 24. Alasan penolakan ditampilkan apa adanya. Baris kelas dikunci dengan `SELECT ... FOR UPDATE` selama pengecekan supaya dua mahasiswa tidak sama-sama mengambil kursi terakhir.
- Dosen dan ruang tidak boleh punya dua kelas pada jam yang beririsan. Kelas yang bersambung (selesai 10:30, mulai 10:30) tidak dianggap bentrok.
- Nilai akhir = 30% tugas + 30% UTS + 40% UAS. Huruf mutu: A mulai 85, B mulai 70, C mulai 55, D mulai 40, selain itu E. IPS dan IPK = jumlah (SKS x bobot huruf) dibagi jumlah SKS dari mata kuliah yang sudah bernilai. Rumus ada di `siakad_helper.php` dan diuji oleh `tests/nilai_test.php`.
- Input nilai bersifat atomik: bila satu baris salah, tidak ada yang disimpan. Dosen hanya bisa menilai kelasnya sendiri.
- Dosen yang masih mengampu kelas, mata kuliah yang sudah dipakai, dan kelas yang sudah punya peserta tidak bisa dihapus.

```php
// Kelas_model::bentrok() - irisan jam: mulai_lama < selesai_baru DAN mulai_baru < selesai_lama
$this->_dasar()
	->where('k.periode', $d['periode'])->where('k.hari', $d['hari'])
	->where('k.jam_mulai <', $d['jam_selesai'])->where('k.jam_selesai >', $d['jam_mulai'])
	->group_start()->where('k.dosen_id', $d['dosen_id'])->or_where('k.ruang', $d['ruang'])->group_end();
```

![Dashboard admin: total mahasiswa per program studi, dosen, kelas, dan kelas terpadat.](screenshots/s01-dashboard-admin.png)

![Jadwal bentrok ditolak: dosen sudah mengajar di jam yang beririsan.](screenshots/s02-jadwal-bentrok.png)

![KRS mahasiswa: KRS saya dan kelas tersedia.](screenshots/s03-krs.png)

![KRS menolak kelas yang jadwalnya bentrok, alasan ditampilkan apa adanya.](screenshots/s08-krs-ditolak.png)

![Jadwal kuliah mingguan mahasiswa.](screenshots/s09-jadwal-mahasiswa.png)

![KHS: IPK, SKS bernilai, serta nilai dan IPS per periode.](screenshots/s04-khs.png)

![Input nilai dosen: nilai akhir dan huruf muncul langsung saat mengetik.](screenshots/s05-input-nilai.png)

![Admin membuka /krs yang khusus mahasiswa: 403.](screenshots/s06-admin-krs-403.png)

![SIAKAD di HP: Login, Dashboard, menu terbuka, KRS.](screenshots/s07-hp.png)

## 3. Latihan 2b: Toko Online

URL awal `http://localhost/tokoonline/`. Akun uji: `admin@lapak.test` / `admin123` dan pelanggan `budi@mail.com` / `budi123`. Pelanggan baru bisa mendaftar sendiri.

| Peran | Yang bisa dilakukan |
|---|---|
| Tamu | Melihat katalog, mencari dan menyaring per kategori, melihat detail produk, mengisi keranjang |
| Pelanggan | Checkout, melihat riwayat dan detail pesanan, membatalkan pesanan yang masih baru |
| Admin | Kelola kategori, produk (termasuk foto), pesanan dan statusnya, serta melihat daftar pelanggan dan dashboard penjualan |

**Basis data.** Lima tabel: `user`, `kategori`, `produk`, `pesanan`, dan `pesanan_item`. Nama dan harga disalin ke `pesanan_item` saat pesanan dibuat, jadi mengubah produk sesudahnya tidak mengubah riwayat. Produk yang pernah dipesan hanya disembunyikan, tidak dihapus.

**Aturan penting**

- Keranjang disimpan di sesi dan hanya berisi ID produk dan jumlah. Harga dan stok selalu dibaca ulang dari basis data.
- Ongkos kirim Rp15.000, gratis bila subtotal mencapai Rp500.000.
- Checkout dibuat dalam satu transaksi. Stok dikurangi dengan satu perintah atomik (`UPDATE ... SET stok = stok - N WHERE stok >= N`), sehingga dua pelanggan yang berebut stok terakhir tidak membuat stok negatif. Bila satu langkah gagal, semuanya dibatalkan.
- Status pesanan hanya maju satu langkah: baru, dibayar, dikirim, selesai. Pesanan bisa dibatalkan sebelum dikirim (pelanggan hanya saat masih baru), dan stok dikembalikan tepat satu kali.
- Pelanggan hanya bisa membuka pesanannya sendiri. Unggah foto produk dibatasi ke JPG dan PNG maksimal 2 MB, dan folder unggahan tidak bisa menjalankan PHP.

```php
// Pesanan_model::buat() - di dalam transaksi
$this->db->query('UPDATE produk SET stok = stok - ? WHERE id = ? AND aktif = 1 AND stok >= ?',
	array($it['qty'], $it['id'], $it['qty']));
if ($this->db->affected_rows() !== 1)
{
	$this->db->trans_rollback();
	return array(NULL, 'Stok '.$it['nama'].' tidak lagi mencukupi.');
}
```

**Uji aturan yang tidak terlihat di screenshot** (dijalankan dengan `curl` ke aplikasi yang sedang berjalan):

- Budi dan Siti sama-sama memasukkan 2 Tumbler (stok 2) lalu checkout bersamaan: satu pesanan dibuat, yang lain kembali ke keranjang dengan pesan stok tidak cukup, stok akhir 0.
- Pesanan Siti dibatalkan dua kali berturut-turut: stok kembali dari 0 ke 2, bukan 4, karena pembatalan hanya berlaku bila `UPDATE pesanan SET status = 'batal' WHERE status IN (...)` mengenai satu baris.
- Di SIAKAD, dosen mengirim dua baris nilai dengan satu nilai 150: muncul “1 baris bermasalah. Tidak ada nilai yang disimpan.” dan tidak ada baris yang berubah. Setelah diperbaiki (80, 80, 95) tersimpan nilai akhir 86.00 dengan huruf A.

![Katalog: grid produk, chip kategori, dan keterangan stok.](screenshots/t01-katalog.png)

![Detail produk: jumlah dibatasi stok dan produk serupa.](screenshots/t02-detail-produk.png)

![Keranjang: jumlah per barang, subtotal, ongkir gratis, dan total.](screenshots/t03-keranjang.png)

![Checkout: data penerima, metode pembayaran, dan ringkasan pesanan.](screenshots/t04-checkout.png)

![Pesanan baru: stepper status dan petunjuk transfer.](screenshots/t05-pesanan-baru.png)

![Dashboard admin: omzet, pesanan per status, stok menipis, dan produk terlaris.](screenshots/t06-dashboard-admin.png)

![Detail pesanan di admin: panel Tindakan hanya menawarkan langkah yang diizinkan.](screenshots/t07-detail-pesanan-admin.png)

![Produk yang pernah dipesan tidak bisa dihapus, hanya disembunyikan.](screenshots/t08-produk-disembunyikan.png)

![Toko di HP: Katalog, Keranjang, Checkout, Detail pesanan.](screenshots/t09-hp.png)
