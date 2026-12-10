# ShopEase!: Praktikum Product Management (Tugas 12 PBKK)

Nama: Gilbran Mahdavikia Raja  
NRP: 5025241134  
Kelas: PBKK C

## ShopEase!

Praktikum Product Management melanjutkan ShopEase dari Tugas 11 (Authentication System). Akun, login, dan filter peran dari tugas sebelumnya tetap dipakai, lalu ditambah modul katalog: kategori, produk, galeri gambar, inventori, dan dashboard produk. Halaman `/produk` untuk pengunjung sekarang membaca data dari database, bukan dari array di controller.

Proyek ini memakai CodeIgniter 4.7.7, PHP 8.2, dan MariaDB dari XAMPP. Tampilannya tetap memakai hasil deal **taste skill** dari Tugas 10: latar putih, tinta hitam, aksen merah `#d92b21`, serta huruf Fraunces dan Figtree. Teks semua halaman baru diperiksa dengan `copy-lint.mjs` dari taste skill dan hasilnya 0 FAIL. Ada 4 WARN `copy-stat-strip` di dashboard, daftar produk, inventori, dan etalase. Angka di sana adalah jumlah asli dari tabel `products`, jadi tetap dipertahankan.

### Tahap 1. Database dan ERD

- Tiga tabel ditambahkan ke `db_shopease`: `categories`, `products`, dan `product_images`. Satu kategori bisa punya banyak produk, dan satu produk bisa punya banyak gambar.
- Kolom `slug` dibuat unik, harga memakai `DECIMAL(12,2)`, stok tidak boleh negatif, dan status hanya boleh `tersedia` atau `tidak_tersedia`.
- Data awal berisi 5 kategori (Elektronik, Tas, Sepatu, Aksesori, Rumah), 15 produk, dan 20 baris gambar. Gambar contoh dibuat dari foto toko di Tugas 10 oleh `database/buat_gambar_contoh.php`. Beberapa produk varian memakai foto yang sama, dan satu produk (Cangkir keramik isi dua) sengaja dibiarkan tanpa gambar untuk menguji placeholder.
- Program dijalankan dan diuji dengan MariaDB 10.4 dari XAMPP. Skema lengkap ada di `database/db_shopease.sql`.

ERD disusun dari kolom database yang dipakai: categories 1 → N products, products 1 → N product_images.

![ERD ShopEase dengan primary key, foreign key, dan hubungan antartabel.](screenshots/01-erd.png)

Definisi tabel produk:

```sql
CREATE TABLE products (
    id_product  INT AUTO_INCREMENT PRIMARY KEY,
    id_category INT NOT NULL,
    name        VARCHAR(150) NOT NULL,
    slug        VARCHAR(180) NOT NULL UNIQUE,
    description TEXT,
    price       DECIMAL(12,2) NOT NULL DEFAULT 0,
    stock       INT NOT NULL DEFAULT 0,
    status      ENUM('tersedia','tidak_tersedia') NOT NULL DEFAULT 'tersedia',
    created_at  DATETIME NULL,
    updated_at  DATETIME NULL,
    CONSTRAINT fk_product_category
        FOREIGN KEY (id_category) REFERENCES categories (id_category)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_price CHECK (price >= 0),
    CONSTRAINT chk_stock CHECK (stock >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Gambar ikut terhapus bila produknya dihapus:

```sql
CONSTRAINT fk_image_product
    FOREIGN KEY (id_product) REFERENCES products (id_product)
    ON UPDATE CASCADE ON DELETE CASCADE
```

![Struktur tiga tabel, dibaca langsung dari MariaDB dengan DESCRIBE.](screenshots/02-struktur.png)

![Contoh baris kategori, produk, dan gambar di database.](screenshots/03-isi.png)

Percobaan menghapus kategori yang masih dipakai, langsung di MariaDB, ditolak dengan `ERROR 1451 (23000)`, dan kategorinya tetap ada.

![Bukti foreign key: penghapusan kategori Elektronik yang berisi 4 produk ditolak database.](screenshots/04-fk.png)

### Tahap 2. Model

- Setiap tabel punya Model sendiri: `CategoryModel`, `ProductModel`, dan `ProductImageModel`. `allowedFields` membatasi kolom yang bisa ditulis lewat Model.
- `useTimestamps` mengisi waktu pencatatan. Tabel gambar hanya punya `created_at`, jadi `updatedField` dikosongkan.
- Trait `SlugUnik` membuat slug dari nama. Kalau slug sudah dipakai, ditambahkan akhiran `-2`, `-3`, dan seterusnya. Saat mengubah data, ID baris yang sedang diubah tidak ikut dihitung.

```php
class ProductModel extends Model
{
    use SlugUnik;

    protected $table         = 'products';
    protected $primaryKey    = 'id_product';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_category', 'name', 'slug', 'description', 'price', 'stock', 'status'];
    protected $useTimestamps = true;
}
```

```php
protected $table         = 'product_images';
protected $primaryKey    = 'id_image';
protected $allowedFields = ['id_product', 'image', 'is_primary'];
protected $useTimestamps = true;
protected $updatedField  = '';
```

```php
public function slugUnik(string $nama, ?int $kecuali = null): string
{
    $dasar = url_title(convert_accented_characters($nama), '-', true) ?: 'item';
    $slug  = $dasar;
    for ($n = 2; $this->slugDipakai($slug, $kecuali); $n++) {
        $slug = $dasar . '-' . $n;
    }
    return $slug;
}
```

`CategoryModel::withCounts()` memakai LEFT JOIN supaya kategori kosong tetap muncul dengan jumlah produk 0. `ProductModel::filtered()` menggabungkan nama kategori dan thumbnail (gambar utama) dengan pencarian serta filter.

### Tahap 3. Controller

- `ProductController` menangani daftar, formulir tambah, simpan, detail, formulir ubah, pembaruan, penghapusan, pergantian gambar utama, dan penghapusan gambar.
- `CategoryController` menangani CRUD kategori. `InventoryController` mengurus stok, `ProductDashboardController` menghitung ringkasan, dan `StoreController` menampilkan etalase untuk pengunjung (`/produk` dan `/produk/{slug}`).
- Validasi dilakukan di server dengan `validateData()`. Kategori harus berupa ID yang benar-benar ada, harga tidak boleh negatif, stok harus bilangan bulat 0 atau lebih, dan status harus salah satu pilihan yang tersedia. Semua pesan galat ditulis dalam bahasa Indonesia.

```php
$rules = [
    'id_category' => 'required|is_natural_no_zero|is_not_unique[categories.id_category]',
    'name'        => 'required|min_length[3]|max_length[150]',
    'description' => 'permit_empty|max_length[5000]',
    'price'       => 'required|decimal|greater_than_equal_to[0]|less_than[10000000000]',
    'stock'       => 'required|is_natural|less_than[1000000]',
    'status'      => 'required|in_list[tersedia,tidak_tersedia]',
];
```

Produk dan baris gambarnya disimpan dalam satu transaksi. Nama berkas yang sudah dipindahkan dicatat di `$saved`, supaya bisa dihapus lagi kalau transaksi gagal.

```php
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
}
```

Sebelum kategori dihapus, controller memeriksa apakah masih ada produk yang memakainya. Foreign key tetap menjadi pengaman terakhir di database.

```php
$dipakai = (new ProductModel())->where('id_category', $id)->countAllResults();
if ($dipakai > 0) {
    return redirect()->to('admin/categories')->with('galat_halaman',
        'Kategori ' . $item['name'] . ' masih dipakai ' . $dipakai .
        ' produk. Pindahkan atau hapus produknya terlebih dahulu.');
}
```

### Tahap 4. Routing

- Auto routing dimatikan (`$autoRoute = false`). Setiap alamat dan metode HTTP didaftarkan satu per satu.
- Halaman daftar, tambah, ubah, detail, kategori, inventori, dashboard produk, dan pergantian gambar utama memakai filter `auth:admin,operator`.
- Penghapusan produk, kategori, dan gambar memakai `auth:admin`. Semua perubahan data memakai POST, dan token CSRF diperiksa oleh filter global `csrf`.

```php
$routes->group('admin', ['filter' => 'auth:admin,operator'], static function ($routes) {
    $routes->get('dashboard', 'ProductDashboardController::index');
    $routes->get('products', 'ProductController::index');
    $routes->get('products/create', 'ProductController::create');
    $routes->post('products/store', 'ProductController::store');
    $routes->get('products/detail/(:num)', 'ProductController::show/$1');
    $routes->get('products/edit/(:num)', 'ProductController::edit/$1');
    $routes->post('products/update/(:num)', 'ProductController::update/$1');
    $routes->post('images/primary/(:num)', 'ProductController::setPrimary/$1');
    // kategori dan inventori ...
});
```

```php
$routes->group('admin', ['filter' => 'auth:admin'], static function ($routes) {
    $routes->post('products/delete/(:num)', 'ProductController::delete/$1');
    $routes->post('categories/delete/(:num)', 'CategoryController::delete/$1');
    $routes->post('images/delete/(:num)', 'ProductController::deleteImage/$1');
});
```

![Daftar route dari php spark routes, lengkap dengan filter yang berjalan sebelum controller.](screenshots/05-routes.png)

### Tahap 5. View Kategori

- Daftar kategori menampilkan nama, slug, deskripsi, jumlah produk, dan tombol aksi.
- Tambah dan ubah kategori memakai view formulir yang sama. Nama kategori harus unik (`is_unique` dengan pengecualian ID), jadi menyimpan kategori tanpa mengganti namanya tetap diperbolehkan.
- Tombol hapus meminta konfirmasi browser. Kategori yang masih berisi produk ditolak, dan pesannya menjelaskan apa yang perlu dilakukan.

![Skenario 1: kategori Perjalanan berhasil dibuat dan muncul dengan 0 produk.](screenshots/06-kategori-tambah.png)

![Nama kategori yang sudah dipakai ditolak, dan formulir menampilkan pesan validasi.](screenshots/07-kategori-kembar.png)

![Skenario 8: kategori Elektronik yang masih punya produk tidak bisa dihapus.](screenshots/08-kategori-hapus-ditolak.png)

### Tahap 6. View Produk

- Daftar produk menampilkan thumbnail, nama, slug, kategori, harga dalam Rupiah, stok, status, dan aksi. Satu halaman berisi 8 produk.
- Formulir tambah dan ubah memakai view yang sama. Kolom yang salah diberi garis merah dengan pesan di bawahnya, dan isian sebelumnya tidak hilang.
- Halaman detail menampilkan galeri lengkap dan pengaturan gambar utama. Di layar kecil, tabel berubah menjadi kartu.

![Daftar produk awal dengan thumbnail, kategori, harga, stok, status, dan pagination.](screenshots/09-produk-daftar.png)

![Skenario 3: produk tanpa kategori, nama kosong, harga negatif, dan stok negatif ditolak.](screenshots/10-produk-invalid.png)

![Skenario 2: Headphone Demo Gilbran tersimpan bersama 3 gambar dan muncul paling atas.](screenshots/12-produk-tersimpan.png)

![Halaman detail menampilkan tiga gambar hasil unggahan dan penanda gambar utama.](screenshots/13-produk-detail.png)

![Skenario 4: harga Headphone Demo Gilbran diubah menjadi Rp475.000 dan stoknya menjadi 24.](screenshots/14-produk-ubah.png)

![Skenario 5: Produk uji penghapusan dihapus, termasuk baris gambar dan berkasnya.](screenshots/15-produk-hapus.png)

### Tahap 7. Upload gambar

- Formulir memakai `multipart/form-data` dan input `images[]`, jadi beberapa berkas bisa dikirim sekaligus. Berkas juga bisa diseret ke kotak unggahan.
- Server memeriksa isi berkas dengan MIME dan `getimagesize()`. Format yang diterima hanya JPG, PNG, dan WEBP. Ukuran maksimal 2 MB per berkas dan 6000 piksel per sisi. Satu kali simpan paling banyak 3 berkas, dan satu produk paling banyak punya 8 gambar.
- Semua berkas diperiksa sebelum data produk disimpan. Kalau satu berkas saja tidak lolos, seluruh kiriman ditolak.
- Nama berkas dibuat acak dari 16 byte `random_bytes()`, sehingga panjangnya 32 karakter heksadesimal. Ekstensinya diambil dari MIME, bukan dari nama berkas yang dikirim pengguna.

```php
public const TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

$info = @getimagesize($f->getTempName());
if (! isset(self::TYPES[$f->getMimeType()]) || ! $info) {
    return "Berkas {$nama} bukan gambar JPG, PNG, atau WEBP.";
}
if (max($info[0], $info[1]) > self::MAX_SIDE) {
    return "Gambar {$nama} lebih dari 6000 piksel di salah satu sisinya.";
}

$name = bin2hex(random_bytes(16)) . '.' . $ext;
$f->move(self::folder(), $name);
```

Berkas disimpan di `public/uploads/products`. Folder itu diberi `.htaccess` yang menolak menjalankan skrip di Apache. Karena data contoh memakai satu foto untuk beberapa produk, berkas hanya dihapus dari disk bila tidak ada lagi baris `product_images` yang memakainya.

![Skenario 6: berkas JPG, PNG, dan WEBP tampil sebagai pratinjau lengkap dengan nama dan ukurannya sebelum disimpan.](screenshots/11-upload-pratinjau.png)

Pratinjau dibuat dengan JavaScript. Berkas dari input dibaca, `URL.createObjectURL()` membuat alamat gambar sementara, lalu alamat itu dilepas lagi setelah gambarnya selesai dimuat. Berkas yang formatnya salah atau ukurannya lebih dari 2 MB sudah diberi tanda merah di pratinjau, tetapi keputusan akhir tetap di server.

![Berkas teks bernama palsu.png ditolak karena isinya tidak bisa dibaca sebagai gambar.](screenshots/16-gambar-palsu.png)

### Tahap 8. Testing

Kesepuluh skenario dari modul diuji lewat request ke aplikasi yang berjalan (curl dengan sesi dan token CSRF), lalu hasilnya dicek langsung di database dan di folder unggahan. Semua skenario lolos.

| No | Skenario | Hasil yang diharapkan | Hasil | Bukti |
|---|---|---|---|---|
| 1 | Tambah kategori | Data tersimpan | Lulus | Tahap 5, kategori Perjalanan |
| 2 | Tambah produk | Data tersimpan | Lulus | Tahap 6, Headphone Demo Gilbran |
| 3 | Tambah produk tanpa kategori | Ditolak | Lulus | Tahap 6, validasi produk |
| 4 | Edit produk | Data berubah | Lulus | Tahap 6, harga dan stok baru |
| 5 | Hapus produk | Data dan gambar terhapus | Lulus | Tahap 6; baris produk, baris gambar, dan berkasnya hilang |
| 6 | Upload gambar | File dan metadata tersimpan | Lulus | Tahap 6 dan 7; 3 baris gambar, 3 berkas di disk |
| 7 | Tambah produk dengan stok 0 | Tersimpan | Lulus | Bantal leher perjalanan tersimpan dengan stok 0 |
| 8 | Hapus kategori yang masih dipakai | Ditolak | Lulus | Tahap 1 (ERROR 1451) dan Tahap 5 |
| 9 | Customer membuka halaman admin | Ditolak | Lulus | Bagian 4 |
| 10 | Operator membuka halaman produk | Diizinkan | Lulus | Bagian 4 |

Selain sepuluh skenario itu, ada pemeriksaan tambahan yang juga lolos:

- nama kategori kembar ditolak, sedangkan menyimpan kategori dengan namanya sendiri diterima
- kategori palsu (`id_category=999`) ditolak
- gambar palsu, berkas 19 MB, dan 4 berkas sekaligus ditolak
- produk bernama sama mendapat slug `headphone-over-ear-hitam-2`
- POST tanpa token CSRF mendapat 403
- pencarian `' OR 1=1 -- ` tidak mengembalikan produk apa pun
- pencarian `50%` hanya menemukan produk yang namanya memang mengandung "50%"
- filter tetap terbawa di tautan pagination
- stok negatif ditolak di inventori
- angka dashboard sama dengan hasil `COUNT` dan `SUM` langsung di database
- setelah gambar utama dihapus, gambar lain otomatis menjadi utama
- foto contoh yang dipakai produk lain tidak ikut terhapus dari disk

## 3. Tugas pengembangan

### Product Search

- Pencarian nama, filter kategori, filter status, dan pagination berjalan bersama lewat parameter GET. Tautan ke halaman berikutnya tetap membawa filter yang sedang dipakai.
- Karakter `%`, `_`, dan `!` di-escape, jadi dibaca sebagai bagian nama, bukan wildcard. Nilai pencarian juga di-escape sebelum masuk ke SQL.

```php
$term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($q, 0, 100));
$this->where(
    'products.name LIKE ' . $this->db->escape('%' . $term . '%') . " ESCAPE '!'",
    null,
    false
);
```

![Pencarian "kanvas" menemukan lima produk yang namanya mengandung kata itu.](screenshots/17-cari.png)

![Filter kategori Sepatu dan status Tersedia dipakai bersamaan.](screenshots/18-filter.png)

![Halaman kedua tetap membawa filter status di tautan pagination.](screenshots/19-pagination.png)

Pengunjung toko juga bisa mencari produk dan memilih kategori di `/produk`.

![Etalase /produk dengan pencarian dan chip kategori yang membaca data dari database.](screenshots/26-toko.png)

![Hasil pencarian "kanvas" di etalase.](screenshots/28-toko-cari.png)

![Halaman detail produk untuk pengunjung, dengan galeri dan produk lain di kategori yang sama.](screenshots/27-toko-detail.png)

### Product Image Gallery

- Gambar bisa ditambahkan saat membuat atau mengubah produk. Kalau produk belum punya gambar utama, gambar pertama otomatis menjadi utama.
- Saat gambar utama diganti, penanda utama di gambar lain dilepas dalam transaksi yang sama.
- Menghapus gambar ikut menghapus metadata dan berkasnya. Kalau yang dihapus adalah gambar utama, salah satu gambar yang tersisa menjadi utama. Produk tanpa gambar tetap tampil dengan placeholder di daftar.
- Penghapusan gambar hanya untuk admin. Operator bisa menambah gambar dan mengganti gambar utama.

```php
$db->transStart();
$im->delete($idImage);
$im->ensurePrimary((int) $image['id_product']);
$db->transComplete();

if ($db->transStatus()) {
    (new ProductUpload())->delete([$image['image']]);
}
```

![Gambar kedua dijadikan utama: penanda pindah dan urutan galeri berubah.](screenshots/20-gambar-utama.png)

![Gambar utama dihapus: berkasnya hilang dari disk dan gambar yang tersisa menjadi utama.](screenshots/21-hapus-utama.png)

### Inventory Management

- Halaman inventori punya tab Semua, Stok rendah (1 sampai 5), dan Habis (0).
- Produk diurutkan dari stok paling sedikit, dan setiap baris punya isian untuk mengubah jumlah barang.
- Server hanya menerima bilangan bulat 0 sampai 999999. Setelah stok diubah, pengguna dikembalikan ke tab inventori yang dikenal aplikasi. Alamat redirect tidak pernah diambil dari kiriman pengguna, jadi nilai `tab=https://evil.example` tetap kembali ke `/admin/inventory`.

```php
if ($tab === 'low') {
    $m->where('stock >', 0)->where('stock <=', 5);
}
if ($tab === 'empty') {
    $m->where('stock', 0);
}

$balik = 'admin/inventory' . (array_key_exists($tab, self::TABS) && $tab !== 'all' ? '?tab=' . $tab : '');
```

![Stok rendah: Ransel kanvas 20 L (2), Sepatu kanvas slip-on (3), dan Headphone travel lipat (4).](screenshots/22-stok-rendah.png)

![Tab Habis menampilkan produk dengan stok 0.](screenshots/23-stok-habis.png)

![Stok Keyboard mekanik compact diubah dari 0 menjadi 20. Stok negatif juga sudah diuji dan ditolak.](screenshots/24-stok-ubah.png)

### Dashboard Product

Dashboard menampilkan total produk, jumlah kategori, produk tersedia dan tidak tersedia, total unit di gudang, stok rendah, stok habis, dan nilai persediaan (harga × stok). Di bawahnya ada jumlah produk per kategori dan lima produk terbaru.

Ringkasan produk dihitung dengan satu kueri, sedangkan jumlah kategori dihitung terpisah. Hasilnya sudah dicocokkan dengan `COUNT` dan `SUM` yang dijalankan langsung di database.

```sql
SELECT COUNT(*) AS total,
       COALESCE(SUM(status = 'tersedia'), 0)       AS available,
       COALESCE(SUM(status = 'tidak_tersedia'), 0) AS unavailable,
       COALESCE(SUM(stock = 0), 0)                 AS empty,
       COALESCE(SUM(stock BETWEEN 1 AND 5), 0)     AS low,
       COALESCE(SUM(price * stock), 0)             AS value,
       COALESCE(SUM(stock), 0)                     AS units
FROM products
```

![Dashboard setelah pengujian: 16 produk, 6 kategori, 198 unit, dan nilai persediaan Rp63.936.000. Angkanya mengikuti perubahan data selama pengujian.](screenshots/25-dashboard.png)

## 4. Hak akses dan keamanan

| Peran | Lihat, tambah, ubah produk dan kategori | Ubah stok dan gambar utama | Hapus produk, kategori, gambar |
|---|---|---|---|
| Tamu | Diarahkan ke /login | Diarahkan ke /login | Diarahkan ke /login |
| Customer | Ditolak, kembali ke beranda | Ditolak | Ditolak |
| Operator | Boleh | Boleh | Ditolak, tombol hapus tidak ditampilkan |
| Admin | Boleh | Boleh | Boleh |

- Hak akses dijaga oleh `AuthFilter` dari Tugas 11 lewat argumen peran di route (`auth:admin,operator` dan `auth:admin`). Menyembunyikan tombol hapus di tampilan hanya untuk kenyamanan, karena yang menolak tetap filter di server. Saat diuji, POST `admin/products/delete/1` oleh operator diarahkan ke `/operator`, dan produknya tetap ada.
- Semua form memakai `csrf_field()`. POST tanpa token mendapat 403.
- Pencarian memakai `$this->db->escape()` dan `ESCAPE '!'`, sedangkan filter kategori dan status hanya menerima angka atau nilai dari daftar yang dikenal.
- Semua keluaran di view melewati `esc()`.
- Unggahan diperiksa dari isi berkasnya, diberi nama acak, dan disimpan di folder yang tidak menjalankan skrip.

![Skenario 9: customer yang membuka /admin/products dikembalikan ke beranda dengan pesan penolakan.](screenshots/29-customer-ditolak.png)

![Skenario 10: operator bisa membuka daftar produk, tetapi tidak melihat tombol hapus.](screenshots/30-operator-produk.png)

### Tampilan HP

- Sidebar dashboard menjadi menu geser, tabel produk dan inventori berubah menjadi kartu, dan formulir menjadi satu kolom.
- Diuji pada 12 lebar layar (320 sampai 1440 px) di 17 tampilan halaman (tamu, operator, dan admin). Dari 204 pemeriksaan, tidak ada yang bergeser ke samping.

![Tampilan di HP: daftar produk admin, formulir tambah produk, inventori, etalase, dan detail produk.](screenshots/31-mobile.png)

### Cara menjalankan

1. Jalankan MySQL dari XAMPP, lalu impor `database/db_shopease.sql` (`mysql -u root < database/db_shopease.sql`).
2. Dari folder `shopease`, jalankan `php spark serve`, lalu buka `http://localhost:8080`.
3. Akun contoh: `admin@shopease.test` / `admin12345`, `operator@shopease.test` / `operator123`, `budi@shopease.test` / `budi12345`.
