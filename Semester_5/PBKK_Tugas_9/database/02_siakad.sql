CREATE DATABASE IF NOT EXISTS siakad_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE siakad_db;

CREATE TABLE mahasiswa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nim VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  prodi VARCHAR(50) NOT NULL,
  angkatan SMALLINT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE dosen (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nidn CHAR(10) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NULL
) ENGINE=InnoDB;

-- ref_id menunjuk ke mahasiswa.id atau dosen.id sesuai role (NULL untuk admin).
CREATE TABLE user (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','dosen','mahasiswa') NOT NULL,
  ref_id INT NULL
) ENGINE=InnoDB;

CREATE TABLE mata_kuliah (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(10) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  sks TINYINT NOT NULL,
  semester TINYINT NOT NULL
) ENGINE=InnoDB;

-- Kelas = mata kuliah yang dibuka di satu periode oleh satu dosen.
CREATE TABLE kelas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  mk_id INT NOT NULL,
  dosen_id INT NOT NULL,
  periode VARCHAR(20) NOT NULL,
  nama_kelas VARCHAR(2) NOT NULL,
  hari ENUM('Senin','Selasa','Rabu','Kamis','Jumat') NOT NULL,
  jam_mulai TIME NOT NULL,
  jam_selesai TIME NOT NULL,
  ruang VARCHAR(20) NOT NULL,
  kuota SMALLINT NOT NULL,
  UNIQUE KEY uk_kelas (mk_id, periode, nama_kelas),
  FOREIGN KEY (mk_id) REFERENCES mata_kuliah(id),
  FOREIGN KEY (dosen_id) REFERENCES dosen(id)
) ENGINE=InnoDB;

-- Satu baris KRS sekaligus menyimpan nilainya (dipakai KRS, jadwal, dan KHS).
CREATE TABLE krs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  mahasiswa_id INT NOT NULL,
  kelas_id INT NOT NULL,
  tugas DECIMAL(5,2) NULL,
  uts DECIMAL(5,2) NULL,
  uas DECIMAL(5,2) NULL,
  nilai_akhir DECIMAL(5,2) NULL,
  huruf CHAR(1) NULL,
  UNIQUE KEY uk_krs (mahasiswa_id, kelas_id),
  FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id),
  FOREIGN KEY (kelas_id) REFERENCES kelas(id)
) ENGINE=InnoDB;

INSERT INTO mahasiswa (nim, nama, prodi, angkatan) VALUES
('2021001', 'Rina Wulandari', 'Teknik Informatika', 2021),
('2021002', 'Dimas Prasetyo', 'Teknik Informatika', 2021),
('2021003', 'Nadia Putri', 'Sistem Informasi', 2021),
('2021004', 'Fajar Hidayat', 'Teknologi Informasi', 2021),
('2021005', 'Ayu Kartika', 'Teknik Informatika', 2021),
('2021006', 'Rizky Maulana', 'Sistem Informasi', 2021);

INSERT INTO dosen (nidn, nama, email) VALUES
('0410018801', 'Dr. Ahmad Fauzi, S.Kom., M.Kom.', 'ahmad.fauzi@kampus.ac.id'),
('0410018802', 'Siti Rahmawati, S.T., M.Kom.', 'siti.rahma@kampus.ac.id'),
('0410018803', 'Budi Santoso, S.Kom., M.T.', 'budi.santoso@kampus.ac.id');

-- Password awal = username.
INSERT INTO user (username, password, role, ref_id) VALUES
('admin',      '$2y$12$E7N0OG7f2lDVPajQyJCYquxuP.1vFn9uxVgaOD1xAPwAX1ADFNjI2', 'admin', NULL),
('0410018801', '$2y$12$Npe7ftAXk3hXGRzLK7vEd.izO6PACK4ptjQC8D1MhU24cT4BdM/Om', 'dosen', 1),
('0410018802', '$2y$12$u/DDPzfD4HDzACf56WVl1eBN5TOtXyXQuspV1Ncb1OkK.TfaGqlrW', 'dosen', 2),
('0410018803', '$2y$12$qZ7MsbgkVjmA7aaXcQcbxu4dIXM0BB30LeXlxqPYizFXqEQRLxpTq', 'dosen', 3),
('2021001', '$2y$12$joUZXmFudj1BChCe.BhDg.ZWjrioN4vAuYsJztwWZhoGmhh2IqBqS', 'mahasiswa', 1),
('2021002', '$2y$12$.z4NbZOf0YTOCs8nJEb8SODTb5SHn5YF2pYuoFoXPjfE84rBm0eQy', 'mahasiswa', 2),
('2021003', '$2y$12$DxdG3xBymjKNz0QRiXFfD.3uHfoijHWGoEUd5PNdQuT58laFAd4by', 'mahasiswa', 3),
('2021004', '$2y$12$ANSHpQOqnWO5raZURwftHeKgsIYonQdTkZdvtPwCafbJS1DFC.Z4e', 'mahasiswa', 4),
('2021005', '$2y$12$BVd/VzXp8.9yINgbYvehG.fkOt8io86T0/ZPbAnqQF/jBOrSeBqhq', 'mahasiswa', 5),
('2021006', '$2y$12$4uFdd.3hVty4rQcXl.pqr.kXY0pRrOG.7ZZVTtMBWvjAChxnXqJES', 'mahasiswa', 6);

INSERT INTO mata_kuliah (kode, nama, sks, semester) VALUES
('IF101', 'Pemrograman Web', 3, 3),
('IF102', 'Basis Data', 3, 3),
('IF103', 'Struktur Data', 3, 2),
('IF104', 'Jaringan Komputer', 3, 4),
('IF105', 'Kecerdasan Buatan', 3, 5),
('IF106', 'Rekayasa Perangkat Lunak', 3, 5),
('IF107', 'Sistem Operasi', 3, 3),
('IF108', 'Statistika', 2, 2),
('IF109', 'Etika Profesi', 2, 4),
('IF110', 'Pemrograman Berbasis Kerangka Kerja', 4, 5);

INSERT INTO kelas (id, mk_id, dosen_id, periode, nama_kelas, hari, jam_mulai, jam_selesai, ruang, kuota) VALUES
-- periode lalu
(1, 3, 2, '2025/2026 Ganjil', 'A', 'Senin', '08:00', '10:30', 'R101', 40),
(2, 7, 3, '2025/2026 Ganjil', 'A', 'Selasa', '10:30', '13:00', 'R102', 40),
(3, 8, 1, '2025/2026 Ganjil', 'A', 'Rabu', '13:00', '14:40', 'R103', 40),
(4, 2, 2, '2025/2026 Genap', 'A', 'Senin', '08:00', '10:30', 'R101', 40),
(5, 4, 3, '2025/2026 Genap', 'A', 'Kamis', '08:00', '10:30', 'R102', 40),
(6, 9, 1, '2025/2026 Genap', 'A', 'Jumat', '08:00', '09:40', 'R103', 40),
-- periode aktif
(7, 10, 1, '2026/2027 Ganjil', 'A', 'Senin', '08:00', '11:20', 'R301', 40),
(8, 10, 2, '2026/2027 Ganjil', 'B', 'Selasa', '13:00', '16:20', 'R302', 40),
(9, 1, 2, '2026/2027 Ganjil', 'A', 'Senin', '10:30', '13:00', 'R302', 35),
(10, 5, 3, '2026/2027 Ganjil', 'A', 'Rabu', '08:00', '10:30', 'R301', 30),
(11, 6, 1, '2026/2027 Ganjil', 'A', 'Kamis', '10:30', '13:00', 'R303', 2),
(12, 5, 3, '2026/2027 Ganjil', 'B', 'Kamis', '13:00', '15:30', 'R301', 30),
(13, 1, 1, '2026/2027 Ganjil', 'B', 'Jumat', '13:00', '15:30', 'R301', 35),
(14, 4, 3, '2026/2027 Ganjil', 'B', 'Selasa', '08:00', '10:30', 'R303', 30);

INSERT INTO krs (mahasiswa_id, kelas_id, tugas, uts, uas) VALUES
-- nilai periode lalu
(1, 1, 88, 82, 90), (1, 2, 75, 70, 72), (1, 3, 90, 85, 88),
(1, 4, 80, 78, 85), (1, 5, 65, 60, 58), (1, 6, 92, 88, 90),
(2, 1, 70, 65, 60), (2, 2, 85, 80, 78), (2, 4, 55, 50, 45),
(3, 1, 90, 92, 95), (3, 3, 78, 74, 70), (3, 5, 60, 55, 52),
(4, 2, 40, 35, 38), (5, 4, 88, 90, 86), (6, 6, 72, 70, 75),
-- periode aktif (belum dinilai)
(1, 7, NULL, NULL, NULL), (1, 10, NULL, NULL, NULL),
(2, 7, NULL, NULL, NULL), (3, 7, NULL, NULL, NULL), (4, 7, NULL, NULL, NULL), (5, 7, NULL, NULL, NULL),
(2, 11, NULL, NULL, NULL), (3, 11, NULL, NULL, NULL),
(4, 9, NULL, NULL, NULL), (5, 9, NULL, NULL, NULL), (6, 9, NULL, NULL, NULL),
(2, 10, NULL, NULL, NULL), (6, 12, NULL, NULL, NULL), (6, 13, NULL, NULL, NULL);

-- Hitung nilai akhir dan huruf mutu untuk data awal (rumus sama dengan siakad_helper.php).
UPDATE krs SET nilai_akhir = ROUND(0.3 * tugas + 0.3 * uts + 0.4 * uas, 2) WHERE tugas IS NOT NULL;
UPDATE krs SET huruf = CASE
  WHEN nilai_akhir >= 85 THEN 'A' WHEN nilai_akhir >= 70 THEN 'B'
  WHEN nilai_akhir >= 55 THEN 'C' WHEN nilai_akhir >= 40 THEN 'D' ELSE 'E' END
WHERE nilai_akhir IS NOT NULL;
