<?php
// Membuat berkas gambar contoh untuk data awal produk dari foto di public/assets/img.
// Jalankan sekali dari folder proyek: php database/buat_gambar_contoh.php
$src = __DIR__ . '/../public/assets/img/';
$dst = __DIR__ . '/../public/uploads/products/';
$daftar = [
    // nama berkas => [foto, zoom]
    'contoh-headphone-1.jpg' => ['photo-f61803610-960.jpg', 1.0],
    'contoh-headphone-2.jpg' => ['photo-f61803610-960.jpg', 1.6],
    'contoh-keyboard-1.jpg'  => ['photo-f76853225-960.jpg', 1.0],
    'contoh-keyboard-2.jpg'  => ['photo-f76853225-960.jpg', 1.7],
    'contoh-ransel-1.jpg'    => ['photo-f64401762-960.jpg', 1.0],
    'contoh-ransel-2.jpg'    => ['photo-f64401762-960.jpg', 1.6],
    'contoh-sepatu-1.jpg'    => ['photo-f136705381-960.jpg', 1.0],
    'contoh-sepatu-2.jpg'    => ['photo-f136705381-960.jpg', 1.6],
    'contoh-jam-1.jpg'       => ['photo-f93055850-960.jpg', 1.0],
    'contoh-jam-2.jpg'       => ['photo-f93055850-960.jpg', 1.7],
    'contoh-kacamata-1.jpg'  => ['photo-f91637390-960.jpg', 1.0],
    'contoh-dompet-1.jpg'    => ['photo-f201958751-960.jpg', 1.0],
    'contoh-cangkir-1.jpg'   => ['photo-f99399002-960.jpg', 1.0],
    'contoh-cangkir-2.jpg'   => ['photo-f99399002-960.jpg', 1.6],
];
foreach ($daftar as $nama => [$foto, $zoom]) {
    $im = imagecreatefromjpeg($src . $foto);
    $w = imagesx($im); $h = imagesy($im);
    // potong 4:3 di tengah, diperbesar sesuai zoom
    $cw = (int) min($w, $h * 4 / 3) / $zoom; $ch = (int) ($cw * 3 / 4);
    $out = imagecreatetruecolor(800, 600);
    imagecopyresampled($out, $im, 0, 0, (int) (($w - $cw) / 2), (int) (($h - $ch) / 2), 800, 600, (int) $cw, $ch);
    imagejpeg($out, $dst . $nama, 82);
    echo "dibuat $nama\n";
}
