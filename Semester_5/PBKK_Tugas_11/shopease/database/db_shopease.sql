-- Database ShopEase untuk praktikum Authentication System (PBKK Tugas 11)
-- Impor lewat phpMyAdmin, atau: mysql -u root < database/db_shopease.sql

CREATE DATABASE IF NOT EXISTS db_shopease CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_shopease;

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
