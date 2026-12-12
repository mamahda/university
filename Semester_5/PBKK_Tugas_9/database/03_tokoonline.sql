CREATE DATABASE IF NOT EXISTS tokoonline_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tokoonline_db;

CREATE TABLE user (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  telepon VARCHAR(20) NULL,
  alamat VARCHAR(255) NULL,
  role ENUM('admin','pelanggan') NOT NULL DEFAULT 'pelanggan',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE kategori (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(50) NOT NULL UNIQUE,
  slug VARCHAR(60) NOT NULL UNIQUE,
  ikon VARCHAR(40) NOT NULL DEFAULT 'fa-box'
) ENGINE=InnoDB;

CREATE TABLE produk (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kategori_id INT NOT NULL,
  nama VARCHAR(100) NOT NULL,
  deskripsi TEXT NULL,
  harga INT UNSIGNED NOT NULL,
  stok INT UNSIGNED NOT NULL DEFAULT 0,
  foto VARCHAR(100) NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (kategori_id) REFERENCES kategori(id)
) ENGINE=InnoDB;

CREATE TABLE pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  nama_penerima VARCHAR(100) NOT NULL,
  telepon VARCHAR(20) NOT NULL,
  alamat VARCHAR(255) NOT NULL,
  metode ENUM('transfer','cod') NOT NULL,
  subtotal INT UNSIGNED NOT NULL,
  ongkir INT UNSIGNED NOT NULL,
  total INT UNSIGNED NOT NULL,
  status ENUM('baru','dibayar','dikirim','selesai','batal') NOT NULL DEFAULT 'baru',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES user(id)
) ENGINE=InnoDB;

-- Nama dan harga disalin saat checkout sehingga riwayat tidak ikut berubah.
CREATE TABLE pesanan_item (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pesanan_id INT NOT NULL,
  produk_id INT NOT NULL,
  nama VARCHAR(100) NOT NULL,
  harga INT UNSIGNED NOT NULL,
  qty INT UNSIGNED NOT NULL,
  FOREIGN KEY (pesanan_id) REFERENCES pesanan(id),
  FOREIGN KEY (produk_id) REFERENCES produk(id)
) ENGINE=InnoDB;

-- admin123, budi123, siti123
INSERT INTO user (nama, email, password, telepon, alamat, role, created_at) VALUES
('Admin Lapak', 'admin@lapak.test', '$2y$12$E7N0OG7f2lDVPajQyJCYquxuP.1vFn9uxVgaOD1xAPwAX1ADFNjI2', NULL, NULL, 'admin', '2026-10-01 08:00:00'),
('Budi Setiawan', 'budi@mail.com', '$2y$12$6wKqJVwhNjD.DYk85yGhsuwKXuMVRPqiACuC8vL22qKfinm9QdCbu', '081234567890', 'Asrama Mahasiswa ITS Blok C No. 12, Keputih, Sukolilo, Surabaya', 'pelanggan', '2026-10-03 10:00:00'),
('Siti Aminah', 'siti@mail.com', '$2y$12$QY7h626HJht/0dwOxTVX3eHWcVgXTVNVShUr1XgkboP5iM1fZukpS', '085711122233', 'Jl. Kejawan Gebang No. 5, Surabaya', 'pelanggan', '2026-10-10 14:00:00');

INSERT INTO kategori (nama, slug, ikon) VALUES
('Alat Tulis', 'alat-tulis', 'fa-pen-fancy'),
('Buku', 'buku', 'fa-book'),
('Elektronik', 'elektronik', 'fa-headphones'),
('Merchandise', 'merchandise', 'fa-tshirt'),
('Camilan', 'camilan', 'fa-cookie-bite');

INSERT INTO produk (kategori_id, nama, deskripsi, harga, stok) VALUES
(1, 'Pulpen Gel 0.5 isi 12', 'Pulpen gel hitam, tinta lancar untuk mencatat kuliah.', 36000, 40),
(1, 'Binder A5 + 100 Kertas', 'Binder kulit sintetis lengkap dengan kertas bergaris.', 55000, 18),
(1, 'Stabilo Pastel Set 6', 'Penanda warna pastel untuk merangkum materi.', 48000, 3),
(2, 'Buku Pemrograman PHP & CodeIgniter', 'Panduan membangun aplikasi web dengan CodeIgniter 3 dari nol.', 125000, 12),
(2, 'Buku Basis Data Relasional', 'Konsep basis data, normalisasi, dan SQL untuk mahasiswa.', 98000, 7),
(2, 'Kalkulus Jilid 1', 'Buku teks kalkulus untuk tahun pertama.', 145000, 0),
(3, 'Headphone Bluetooth', 'Headphone nirkabel dengan baterai 30 jam, cocok untuk kelas daring.', 289000, 9),
(3, 'Flashdisk 64 GB USB 3.2', 'Penyimpanan cepat untuk tugas dan presentasi.', 79000, 25),
(3, 'Mouse Wireless Senyap', 'Mouse 2.4 GHz dengan klik senyap.', 85000, 4),
(3, 'Powerbank 10.000 mAh', 'Pengisian cepat 18W, dua port USB.', 199000, 15),
(4, 'Kaos Informatika', 'Kaos katun combed 30s bergambar logo himpunan.', 95000, 30),
(4, 'Tumbler Kampus 500 ml', 'Tumbler stainless tahan panas dan dingin.', 120000, 2),
(5, 'Kopi Sachet Begadang isi 10', 'Teman mengerjakan tugas sampai pagi.', 25000, 50),
(5, 'Keripik Singkong Pedas 200 g', 'Camilan renyah untuk kerja kelompok.', 18000, 35);

INSERT INTO pesanan (id, kode, user_id, nama_penerima, telepon, alamat, metode, subtotal, ongkir, total, status, created_at) VALUES
(1, 'LK261101A1B2C3', 2, 'Budi Setiawan', '081234567890', 'Asrama Mahasiswa ITS Blok C No. 12, Keputih, Sukolilo, Surabaya', 'transfer', 414000, 15000, 429000, 'selesai', '2026-11-01 09:15:00'),
(2, 'LK261115D4E5F6', 3, 'Siti Aminah', '085711122233', 'Jl. Kejawan Gebang No. 5, Surabaya', 'cod', 573000, 0, 573000, 'dikirim', '2026-11-15 13:40:00'),
(3, 'LK261202A7B8C9', 2, 'Budi Setiawan', '081234567890', 'Asrama Mahasiswa ITS Blok C No. 12, Keputih, Sukolilo, Surabaya', 'transfer', 160000, 15000, 175000, 'dibayar', '2026-12-02 19:05:00'),
(4, 'LK261204F1E2D3', 3, 'Siti Aminah', '085711122233', 'Jl. Kejawan Gebang No. 5, Surabaya', 'transfer', 98000, 15000, 113000, 'batal', '2026-12-04 08:30:00');

INSERT INTO pesanan_item (pesanan_id, produk_id, nama, harga, qty) VALUES
(1, 7, 'Headphone Bluetooth', 289000, 1), (1, 4, 'Buku Pemrograman PHP & CodeIgniter', 125000, 1),
(2, 10, 'Powerbank 10.000 mAh', 199000, 2), (2, 11, 'Kaos Informatika', 95000, 1), (2, 8, 'Flashdisk 64 GB USB 3.2', 80000, 1),
(3, 13, 'Kopi Sachet Begadang isi 10', 25000, 4), (3, 1, 'Pulpen Gel 0.5 isi 12', 30000, 2),
(4, 5, 'Buku Basis Data Relasional', 98000, 1);
