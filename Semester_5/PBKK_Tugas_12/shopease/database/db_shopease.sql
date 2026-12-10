-- Database ShopEase untuk praktikum Product Management (PBKK Tugas 12)
-- Impor lewat phpMyAdmin, atau: mysql -u root < database/db_shopease.sql

CREATE DATABASE IF NOT EXISTS db_shopease CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_shopease;

DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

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

-- Tiga akun contoh, satu per peran. Password sudah di-hash dengan password_hash().
--   admin@shopease.test    / admin12345
--   operator@shopease.test / operator123
--   budi@shopease.test     / budi12345
INSERT INTO users (name, email, password, role, phone, address, created_at, updated_at) VALUES
('Rina Admin',     'admin@shopease.test',    '$2y$10$C3fydL9a1oN0eZqHuqNlsexkqq8xXHdBo.YC61zxNT8l0tVRaRb.q', 'admin',    '081234567801', 'Sukolilo, Surabaya', NOW(), NOW()),
('Dimas Operator', 'operator@shopease.test', '$2y$10$A.I/CMZGGrqC7znaF0VWxe6/dwexi/PxsXw9j.nmhhbBoGv2SzZx6', 'operator', '081234567802', 'Keputih, Surabaya',  NOW(), NOW()),
('Budi Santoso',   'budi@shopease.test',     '$2y$10$/sR0qAXX84h6fwRgeRgNNeGAadTVINkzZXu1t5KiOO9gT00JbrjRq', 'customer', '081234567803', 'Gebang, Surabaya',   NOW(), NOW());

-- ---------------------------------------------------------------------------
-- Product Management: kategori 1 -> N produk, produk 1 -> N gambar
-- ---------------------------------------------------------------------------

CREATE TABLE categories (
    id_category INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL UNIQUE,
    slug        VARCHAR(120) NOT NULL UNIQUE,
    description TEXT,
    created_at  DATETIME NULL,
    updated_at  DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE product_images (
    id_image   INT AUTO_INCREMENT PRIMARY KEY,
    id_product INT NOT NULL,
    image      VARCHAR(255) NOT NULL,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NULL,
    CONSTRAINT fk_image_product
        FOREIGN KEY (id_product) REFERENCES products (id_product)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO categories (id_category, name, slug, description, created_at, updated_at) VALUES
(1, 'Elektronik', 'elektronik', 'Headphone dan keyboard untuk kerja dan main.', NOW(), NOW()),
(2, 'Tas',        'tas',        'Ransel kanvas untuk kuliah dan perjalanan singkat.', NOW(), NOW()),
(3, 'Sepatu',     'sepatu',     'Sepatu kanvas untuk dipakai sehari-hari.', NOW(), NOW()),
(4, 'Aksesori',   'aksesori',   'Jam tangan, kacamata, dan dompet.', NOW(), NOW()),
(5, 'Rumah',      'rumah',      'Perlengkapan meja dan dapur.', NOW(), NOW());

-- created_at dibuat berurutan supaya "produk terbaru" punya urutan yang pasti.
INSERT INTO products (id_product, id_category, name, slug, description, price, stock, status, created_at, updated_at) VALUES
(1,  1, 'Headphone over-ear hitam',   'headphone-over-ear-hitam',   'Bantalan busa tebal, kabel 1,5 m, dan colokan 3,5 mm.', 399000, 18, 'tersedia',       NOW() - INTERVAL 15 DAY, NOW() - INTERVAL 15 DAY),
(2,  1, 'Headphone travel lipat',     'headphone-travel-lipat',     'Versi ringan yang bisa dilipat ke dalam kantong kain.', 329000, 4,  'tersedia',       NOW() - INTERVAL 14 DAY, NOW() - INTERVAL 14 DAY),
(3,  1, 'Keyboard mekanik 87 tombol', 'keyboard-mekanik-87-tombol', 'Switch merah, lampu RGB, dan kabel USB-C yang bisa dilepas.', 529000, 11, 'tersedia', NOW() - INTERVAL 13 DAY, NOW() - INTERVAL 13 DAY),
(4,  1, 'Keyboard mekanik compact',   'keyboard-mekanik-compact',   'Tata letak 60 persen untuk meja yang sempit.', 459000, 0, 'tidak_tersedia',        NOW() - INTERVAL 12 DAY, NOW() - INTERVAL 12 DAY),
(5,  2, 'Ransel kanvas tali kulit',   'ransel-kanvas-tali-kulit',   'Kanvas tebal 24 L dengan tali kulit sapi dan kantong laptop 14 inci.', 349000, 9, 'tersedia', NOW() - INTERVAL 11 DAY, NOW() - INTERVAL 11 DAY),
(6,  2, 'Ransel kanvas 20 L',         'ransel-kanvas-20-l',         'Ukuran lebih kecil untuk bawaan harian.', 299000, 2, 'tersedia',               NOW() - INTERVAL 10 DAY, NOW() - INTERVAL 10 DAY),
(7,  3, 'Sepatu kanvas biru dongker', 'sepatu-kanvas-biru-dongker', 'Kanvas katun dan sol karet krem, ukuran 38 sampai 44.', 289000, 23, 'tersedia', NOW() - INTERVAL 9 DAY, NOW() - INTERVAL 9 DAY),
(8,  3, 'Sepatu kanvas slip-on',      'sepatu-kanvas-slip-on',      'Tanpa tali, dengan karet elastis di kedua sisi.', 259000, 3, 'tersedia',        NOW() - INTERVAL 8 DAY, NOW() - INTERVAL 8 DAY),
(9,  3, 'Sepatu kanvas anak',         'sepatu-kanvas-anak',         'Ukuran 28 sampai 34 dengan perekat, bukan tali.', 189000, 0, 'tidak_tersedia',   NOW() - INTERVAL 7 DAY, NOW() - INTERVAL 7 DAY),
(10, 4, 'Jam tangan putih minimalis', 'jam-tangan-putih-minimalis', 'Pelat putih 38 mm, mesin quartz, tahan cipratan air.', 459000, 7, 'tersedia', NOW() - INTERVAL 6 DAY, NOW() - INTERVAL 6 DAY),
(11, 4, 'Jam tangan rantai baja',     'jam-tangan-rantai-baja',     'Rantai baja tahan karat yang bisa dipendekkan di toko.', 519000, 12, 'tersedia', NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 5 DAY),
(12, 4, 'Kacamata hitam aviator',     'kacamata-hitam-aviator',     'Lensa UV400 dan bingkai logam, sudah termasuk kotak keras.', 219000, 15, 'tersedia', NOW() - INTERVAL 4 DAY, NOW() - INTERVAL 4 DAY),
(13, 4, 'Dompet kulit lipat dua',     'dompet-kulit-lipat-dua',     'Kulit sapi asli dengan enam slot kartu.', 169000, 20, 'tersedia',            NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 3 DAY),
(14, 5, 'Cangkir keramik putih',      'cangkir-keramik-putih',      'Keramik 250 ml, aman untuk microwave dan mesin cuci piring.', 59000, 30, 'tersedia', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY),
(15, 5, 'Cangkir keramik isi dua',    'cangkir-keramik-isi-dua',    'Dua cangkir 250 ml dalam satu kotak hadiah.', 109000, 0, 'tidak_tersedia',     NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY);

INSERT INTO product_images (id_product, image, is_primary, created_at) VALUES
(1,  'contoh-headphone-1.jpg', 1, NOW()), (1,  'contoh-headphone-2.jpg', 0, NOW()),
(2,  'contoh-headphone-2.jpg', 1, NOW()),
(3,  'contoh-keyboard-1.jpg',  1, NOW()), (3,  'contoh-keyboard-2.jpg',  0, NOW()),
(4,  'contoh-keyboard-2.jpg',  1, NOW()),
(5,  'contoh-ransel-1.jpg',    1, NOW()), (5,  'contoh-ransel-2.jpg',    0, NOW()),
(6,  'contoh-ransel-2.jpg',    1, NOW()),
(7,  'contoh-sepatu-1.jpg',    1, NOW()), (7,  'contoh-sepatu-2.jpg',    0, NOW()),
(8,  'contoh-sepatu-2.jpg',    1, NOW()),
(9,  'contoh-sepatu-1.jpg',    1, NOW()),
(10, 'contoh-jam-1.jpg',       1, NOW()), (10, 'contoh-jam-2.jpg',       0, NOW()),
(11, 'contoh-jam-2.jpg',       1, NOW()),
(12, 'contoh-kacamata-1.jpg',  1, NOW()),
(13, 'contoh-dompet-1.jpg',    1, NOW()),
(14, 'contoh-cangkir-1.jpg',   1, NOW()), (14, 'contoh-cangkir-2.jpg',   0, NOW());
-- Produk 15 sengaja tanpa gambar: daftar memakai placeholder.
