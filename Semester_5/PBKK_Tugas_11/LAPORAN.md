# ShopEase!: Praktikum Authentication System (Tugas 11 PBKK)

Nama: Gilbran Mahdavikia Raja  
NRP: 5025241134  
Kelas: PBKK C

## ShopEase!

ShopEase adalah aplikasi toko online fiktif yang dibuat untuk praktikum Authentication System di mata kuliah Pemrograman Berbasis Kerangka Kerja. Yang dibangun baru sistem akunnya, belum toko lengkap dengan keranjang atau pembayaran: registrasi, login, logout, dan pembatasan halaman berdasarkan peran (customer, operator, admin). Tujuannya melatih alur autentikasi di CodeIgniter 4: data pengguna disimpan di MySQL lewat Model, password di-hash sebelum disimpan, identitas pengguna dijaga lewat Session, lalu Filter memeriksa peran sebelum Controller menampilkan halaman lewat View.

Proyek ini melanjutkan ShopEase dari Tugas 10 (CodeIgniter 4.7.7, PHP 8.2, MariaDB dari XAMPP). Tampilannya tetap memakai hasil deal **taste skill** dari Tugas 10: latar putih, tinta hitam, aksen merah `#d92b21`, huruf Fraunces dan Figtree. Referensi memakai tema plum dan ungu. Tema itu tidak dipakai karena taste skill melarang ungu, jadi kartu anggota tiga peran digambar ulang dengan warna toko: abu gelap untuk customer, merah untuk operator, dan abu terang untuk admin. Teks halaman login, registrasi, profil, dan kedua dashboard diperiksa dengan `copy-lint.mjs` dari taste skill: 0 FAIL. Ada 2 WARN `copy-stat-strip` di dashboard. Angkanya jumlah akun asli dari tabel `users`, jadi tetap dipertahankan.

### Langkah 1. Buat database dan tabel users

- Database `db_shopease` dan tabel `users` dibuat dari file `database/db_shopease.sql`, diimpor ke MariaDB XAMPP. Kolom `role` hanya menerima customer, admin, atau operator, dan `email` dibuat unik.
- File yang sama mengisi tiga akun contoh, satu per peran, dengan password yang sudah di-hash:

| Peran | Email | Password |
|---|---|---|
| Admin | admin@shopease.test | admin12345 |
| Operator | operator@shopease.test | operator123 |
| Customer | budi@shopease.test | budi12345 |

```sql
CREATE TABLE users (
    id_user    INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(100) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('customer','admin','operator') DEFAULT 'customer',
    phone      VARCHAR(20),
    address    TEXT,
    created_at DATETIME NULL,
    updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Langkah 2. Hubungkan CodeIgniter ke database

- Koneksi diatur di `.env`, sesuai pengaturan bawaan XAMPP (pengguna root tanpa password). Nilainya dibaca otomatis oleh `app/Config/Database.php`.
- `encryption.key` dibuat dengan `php spark key:generate`. Kunci ini dipakai untuk menandatangani cookie Ingat saya (tugas tambahan di bawah).

```ini
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8080/'
database.default.hostname = localhost
database.default.database = db_shopease
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi
database.default.port = 3306
```

- Setelah MySQL menyala, server dijalankan dengan `php spark serve`, lalu dibuka di http://localhost:8080. Di XAMPP ekstensi `intl` belum aktif, jadi proyek membawa `php.ini` sendiri di folder `.php` dan server dijalankan dengan `PHPRC` yang menunjuk ke folder itu.

### Langkah 3. Buat UserModel

- `UserModel` memetakan tabel `users`. `allowedFields` membatasi kolom yang boleh diisi, dan `useTimestamps` mengisi `created_at` serta `updated_at` otomatis.
- `cariByEmail()` dipakai saat login. Daftar pengguna untuk dashboard (`terbaru()`) sengaja tidak mengambil kolom password, dan `jumlahPerPeran()` menghitung akun per peran untuk dashboard admin.

```php
class UserModel extends Model
{
    protected $table         = 'users';
    protected $primaryKey    = 'id_user';
    protected $returnType    = 'array';
    protected $allowedFields = ['name', 'email', 'password', 'role', 'phone', 'address'];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function cariByEmail(string $email): ?array
    {
        return $this->where('email', $email)->first();
    }
}
```

### Langkah 4. Buat AuthController

- Registrasi (`store()`): isian divalidasi dengan `validateData()`. Email harus unik (`is_unique[users.email]`) dan password minimal 8 karakter. Jika gagal, pengguna kembali ke formulir dengan pesan per kolom dalam bahasa Indonesia.

```php
$aturan = [
    'name'             => 'required|min_length[3]|max_length[100]',
    'email'            => 'required|valid_email|max_length[100]|is_unique[users.email]',
    'phone'            => 'permit_empty|regex_match[/^(\+62|62|0)8[0-9]{7,11}$/]',
    'address'          => 'permit_empty|max_length[300]',
    'password'         => 'required|min_length[8]|max_length[72]',
    'password_confirm' => 'required|matches[password]',
];
```

- Jika lolos, password di-hash sebelum disimpan. Peran akun baru selalu customer, ditentukan server dan bukan dari formulir, sehingga orang tidak bisa mendaftar sebagai admin.

```php
$this->userModel->insert([
    'name'     => $data['name'],
    'email'    => $data['email'],
    'phone'    => $data['phone'] !== '' ? $data['phone'] : null,
    'address'  => $data['address'] !== '' ? $data['address'] : null,
    'password' => password_hash($data['password'], PASSWORD_DEFAULT),
    'role'     => 'customer', // peran selalu ditentukan server, tidak pernah dari form
]);
```

- Login (`authenticate()`): pengguna dicari lewat email, lalu `password_verify()` memeriksa password. Email tidak terdaftar dan password salah memberi pesan yang sama, supaya email orang lain tidak bisa ditebak. Bila email tidak ada, password tetap dicek terhadap hash palsu supaya waktu responsnya sama.

```php
$user  = $this->userModel->cariByEmail($email);
$cocok = password_verify($password, $user['password'] ?? self::HASH_PALSU) && $user !== null;

if (! $cocok) {
    return redirect()->to('login')
        ->with('galat_form', 'Email atau password salah.')
        ->with('lama', $lama);
}
```

- Jika cocok, `mulai_sesi()` (helper `auth`) mengganti ID sesi lalu menyimpan `isLoggedIn`, `id_user`, `name`, `email`, dan `role`. Pengguna diarahkan sesuai perannya: admin ke `/admin`, operator ke `/operator`, customer ke beranda.

```php
function mulai_sesi(array $user): void
{
    session()->regenerate();
    session()->set([
        'isLoggedIn' => true,
        'id_user'    => (int) $user['id_user'],
        'name'       => $user['name'],
        'email'      => $user['email'],
        'role'       => $user['role'],
    ]);
}
```

```php
$tujuan = redirect()->to(beranda_peran($user['role']))
    ->with('sukses', 'Halo, ' . $user['name'] . '. Kamu berhasil masuk.');
```

- Logout (`logout()`): identitas dihapus dari sesi, ID sesi diganti, dan cookie Ingat saya dihapus. Logout memakai POST dengan token CSRF, jadi tidak bisa dipicu lewat tautan.

```php
session()->remove(['isLoggedIn', 'id_user', 'name', 'email', 'role']);
session()->regenerate(true);
```

### Langkah 5. Daftarkan route

- Registrasi dan login masing-masing punya route GET (menampilkan formulir) dan POST (memproses). Halaman yang dijaga diberi filter `auth`, dan `auth:admin` atau `auth:operator` untuk membatasi peran.

```php
$routes->get('register', 'AuthController::register');
$routes->post('register', 'AuthController::store');
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::authenticate');
$routes->post('logout', 'AuthController::logout');

$routes->get('profil', 'AccountController::profil', ['filter' => 'auth']);
$routes->group('admin', ['filter' => 'auth:admin'], static function ($routes) {
    $routes->get('/', 'AdminController::index');
});
$routes->group('operator', ['filter' => 'auth:operator'], static function ($routes) {
    $routes->get('/', 'OperatorController::index');
});
```

- Hasil `php spark routes`: setiap route melewati filter global `csrf` dan `ingat`, dan route yang dijaga juga melewati `auth`.

![Daftar route dari php spark routes.](screenshots/15-routes.png)

### Langkah 6. Buat view login dan registrasi

- Kedua view memakai layout `layouts/auth.php`: formulir di kiri dan kartu anggota tiga peran di panel kanan. Setiap formulir memuat `csrf_field()`, dan POST tanpa token ditolak dengan status 403.
- Pesan galat tampil di bawah kolom yang bermasalah. Isian lama dikembalikan, kecuali password, dan semua keluaran dibungkus `esc()`.

```php
<form action="<?= base_url('login') ?>" method="post" novalidate class="se-auth-form">
    <?= csrf_field() ?>
```

```php
<button type="submit" class="btn btn-shop btn-lg w-100">Masuk</button>
```

![Halaman Login di /login.](screenshots/02-login.png)

![Login gagal: pesan umum "Email atau password salah." dan password tidak ikut dikembalikan.](screenshots/03-login-gagal.png)

![Halaman Registrasi di /register.](screenshots/04-register.png)

![Registrasi tidak valid: tiap kolom yang salah bertanda merah dengan pesannya sendiri, termasuk email yang sudah terdaftar.](screenshots/05-register-invalid.png)

![Registrasi berhasil: pengguna dibawa ke halaman login dengan email yang sudah terisi.](screenshots/06-register-sukses.png)

### Langkah 7. Buat AuthFilter dan uji hak akses

- `AuthFilter` berjalan sebelum controller. Tamu dialihkan ke `/login`. Pengguna yang sudah login tetapi perannya tidak termasuk yang diizinkan dikembalikan ke beranda perannya dengan pesan penolakan.
- Filter didaftarkan dengan alias `auth` di `app/Config/Filters.php`, lalu dipasang per route di Langkah 5.

```php
if (! session()->get('isLoggedIn')) {
    return redirect()->to('/login')->with('info', 'Silakan masuk dulu untuk membuka halaman itu.');
}

if (! empty($arguments) && ! in_array(session()->get('role'), $arguments, true)) {
    return redirect()->to(beranda_peran(session()->get('role')))
        ->with('galat_halaman', 'Kamu tidak punya akses ke halaman itu.');
}
```

- Hasil uji per peran: customer masuk ke beranda dan profil, operator ke dashboard operator, admin ke dashboard admin. Peran lain yang mencoba membuka halaman itu ditolak, dan tamu yang membuka `/profil`, `/admin`, atau `/operator` dialihkan ke `/login`.

| Uji | Hasil |
|---|---|
| Tamu membuka `/profil`, `/admin`, `/operator` | 302 ke `/login` |
| Customer login | 303 ke `/`, `/profil` 200, `/admin` ditolak ke `/` |
| Operator login | 303 ke `/operator`, `/admin` ditolak ke `/operator` |
| Admin login | 303 ke `/admin`, halaman 200 |
| POST `/login` tanpa token CSRF | 403 |
| Alamat yang tidak terdaftar | 404 |

![Customer setelah login diarahkan ke beranda dengan sapaan namanya.](screenshots/07-customer-beranda.png)

![Customer mencoba membuka /admin: dikembalikan ke beranda dengan pesan penolakan.](screenshots/08-customer-ditolak.png)

![Profil customer. Kartu anggota dan peta akses menunjukkan halaman yang boleh dan tidak boleh dibuka.](screenshots/09-profil.png)

![Dashboard operator di /operator.](screenshots/10-operator.png)

![Dashboard admin di /admin: ringkasan jumlah pengguna dan daftar pengguna terbaru, termasuk akun yang baru mendaftar.](screenshots/11-admin.png)

## Tugas tambahan

### Ingat saya

- Kotak Ingat saya memasang cookie `remember_me` selama 30 hari. Isinya id pengguna, waktu kedaluwarsa, dan tanda tangan HMAC dari `encryption.key`, bukan password. Cookie diberi `HttpOnly` dan `SameSite=Lax`.
- Tanda tangan juga memuat hash password, jadi cookie otomatis tidak berlaku setelah password diganti. Cookie palsu atau rusak ditolak dan dihapus.
- `RememberFilter` (alias `ingat`) berjalan di semua halaman. Jika sesi sudah habis tetapi cookie masih sah, pengguna dimasukkan kembali tanpa login ulang.

```php
$nilai = $request->getCookie(IngatSaya::NAMA);
$user = (new IngatSaya())->baca($nilai);
if ($user !== null) {
    mulai_sesi($user);
}
```

- Diuji dengan curl: setelah cookie sesi dibuang, cookie yang sah tetap membuka `/operator` (200). Cookie yang tanda tangannya diubah dialihkan ke `/login`, dan responsnya menghapus `remember_me`.

### Pembatasan percobaan login

- Lima kali salah password untuk satu email dari satu alamat IP mengunci login selama satu menit, termasuk jika percobaan berikutnya memakai password yang benar. Email lain tidak ikut terkunci, dan penghitung direset setelah login berhasil.

```php
$kunci = 'gagal_login_' . md5($this->request->getIPAddress() . '|' . $email);
if ((int) cache($kunci) >= self::BATAS_GAGAL) {
    return redirect()->to('login')
        ->with('galat_form', 'Terlalu banyak percobaan gagal. Coba lagi sekitar 1 menit.')
        ->with('lama', $lama);
}
```

![Setelah lima kali salah, password yang benar pun ditolak selama satu menit.](screenshots/12-login-terkunci.png)

### Tampilan HP dan halaman 404

- Tampilan memakai warna toko dari Tugas 10: putih, hitam, dan aksen merah. Panel kanan di halaman login disembunyikan di layar kecil, sidebar dashboard menjadi menu geser (offcanvas Bootstrap), dan tabel pengguna berubah menjadi kartu.
- Diuji pada 12 lebar (320 sampai 1440 px) di 11 tampilan halaman (tamu dan ketiga peran), total 132 pemeriksaan, dan tidak ada gulir horizontal.

![Tampilan di HP: Beranda, Masuk, Daftar, Dashboard admin, dan menu dashboard.](screenshots/14-mobile.png)

- Alamat yang tidak terdaftar menampilkan halaman 404 bermerek ShopEase.

![Halaman 404 untuk alamat yang tidak terdaftar.](screenshots/13-404.png)
