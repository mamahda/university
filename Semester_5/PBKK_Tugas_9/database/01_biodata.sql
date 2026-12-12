CREATE DATABASE IF NOT EXISTS biodata_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE biodata_db;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  nama VARCHAR(100) NOT NULL,
  role ENUM('admin','user') NOT NULL DEFAULT 'user'
) ENGINE=InnoDB;

CREATE TABLE mahasiswa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nrp VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  jurusan VARCHAR(50) NOT NULL,
  email VARCHAR(100) NULL,
  foto VARCHAR(100) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- password: admin123 dan user123
INSERT INTO users (username, password, nama, role) VALUES
('admin', '$2y$12$E7N0OG7f2lDVPajQyJCYquxuP.1vFn9uxVgaOD1xAPwAX1ADFNjI2', 'Administrator', 'admin'),
('user',  '$2y$12$hXa8ZHQ39ct3w6uDWM/0s.ROKhXyWqUcwuhwWY0SObZ4Udtj4Y2Ju', 'Operator Biasa', 'user');

INSERT INTO mahasiswa (nrp, nama, jurusan, email) VALUES
('5025241001', 'Andi Pratama', 'Teknik Informatika', 'andi.pratama@student.its.ac.id'),
('5025241002', 'Bunga Lestari', 'Teknik Informatika', 'bunga.lestari@student.its.ac.id'),
('5026241003', 'Cahya Nugraha', 'Sistem Informasi', 'cahya.n@student.its.ac.id'),
('5027241004', 'Dewi Anggraini', 'Teknologi Informasi', NULL),
('5024241005', 'Eko Saputra', 'Teknik Komputer', 'eko.saputra@student.its.ac.id'),
('5026241006', 'Fitri Handayani', 'Sistem Informasi', 'fitri.h@student.its.ac.id'),
('5025241007', 'Gilang Ramadhan', 'Teknik Informatika', NULL),
('5029241008', 'Hana Safitri', 'Sains Data', 'hana.safitri@student.its.ac.id');
