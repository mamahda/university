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
