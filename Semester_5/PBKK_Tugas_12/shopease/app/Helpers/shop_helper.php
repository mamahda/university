<?php

if (! function_exists('rupiah')) {
    /**
     * Format angka menjadi harga rupiah, contoh 189000 menjadi "Rp189.000".
     */
    function rupiah(int|float $angka): string
    {
        return 'Rp' . number_format($angka, 0, ',', '.');
    }
}

if (! function_exists('aset')) {
    /**
     * Alamat lengkap file di public/assets.
     */
    function aset(string $path): string
    {
        return base_url('assets/' . ltrim($path, '/'));
    }
}

if (! function_exists('menu_aktif')) {
    /**
     * Kembalikan " active" bila menu sama dengan halaman yang sedang dibuka.
     */
    function menu_aktif(string $menu, ?string $halaman): string
    {
        return $menu === $halaman ? ' active' : '';
    }
}

if (! function_exists('gambar_produk')) {
    /**
     * Alamat gambar produk di public/uploads/products, atau null bila produk belum punya gambar.
     */
    function gambar_produk(?string $file): ?string
    {
        return $file ? base_url('uploads/products/' . rawurlencode($file)) : null;
    }
}

if (! function_exists('label_status')) {
    function label_status(string $status): string
    {
        return $status === 'tersedia' ? 'Tersedia' : 'Tidak tersedia';
    }
}

if (! function_exists('kelas_stok')) {
    /**
     * Penanda stok: habis (0), rendah (1-5), atau aman.
     */
    function kelas_stok(int|string $stok): string
    {
        $stok = (int) $stok;

        return $stok === 0 ? 'empty' : ($stok <= 5 ? 'low' : 'ok');
    }
}
