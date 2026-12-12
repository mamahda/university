<?php

/** Fungsi kecil yang dipakai di banyak view dan controller. */

if (! function_exists('rupiah')) {
    function rupiah($n): string
    {
        return 'Rp' . number_format((float) $n, 0, ',', '.');
    }
}

if (! function_exists('tgl')) {
    /** "Sab, 20 Des 2026" atau dengan jam bila $jam = true. */
    function tgl(?string $date, bool $jam = false): string
    {
        if (! $date) {
            return '—';
        }
        $hari  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $t     = strtotime($date);

        return $hari[(int) date('w', $t)] . ', ' . date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t)
            . ($jam ? ', ' . date('H:i', $t) : '');
    }
}

if (! function_exists('jam')) {
    function jam(?string $time): string
    {
        return $time ? substr($time, 0, 5) : '—';
    }
}

if (! function_exists('status_pill')) {
    /** Satu pill status per baris: warna berarti baik/buruk/menunggu, bukan dekorasi. */
    function status_pill(string $status): string
    {
        $map = [
            'Paid' => 'pos', 'Valid' => 'pos', 'published' => 'pos', 'active' => 'pos', 'Used' => '',
            'Pending' => 'warn', 'pending' => 'warn', 'draft' => '',
            'Expired' => 'neg', 'Cancelled' => 'neg', 'Failed' => 'neg', 'inactive' => 'neg', 'archived' => '', 'Refunded' => '',
        ];
        $label = [
            'Paid' => 'Lunas', 'Pending' => 'Menunggu bayar', 'Expired' => 'Kedaluwarsa', 'Cancelled' => 'Dibatalkan',
            'Refunded' => 'Dikembalikan', 'Failed' => 'Gagal', 'Valid' => 'Belum dipakai', 'Used' => 'Sudah masuk',
            'published' => 'Tayang', 'pending' => 'Menunggu persetujuan', 'draft' => 'Draf', 'archived' => 'Arsip',
            'active' => 'Aktif', 'inactive' => 'Nonaktif',
        ];

        return '<span class="pill ' . ($map[$status] ?? '') . '">' . esc($label[$status] ?? $status) . '</span>';
    }
}

if (! function_exists('me')) {
    /** Pengguna yang sedang login (array) atau null. */
    function me(?string $key = null)
    {
        $u = session('user');

        return $key ? ($u[$key] ?? null) : $u;
    }
}

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        static $cache = null;
        if ($cache === null) {
            $cache = [];
            foreach (db_connect()->table('settings')->get()->getResultArray() as $r) {
                $cache[$r['key']] = $r['value'];
            }
        }

        return $cache[$key] ?? $default;
    }
}

if (! function_exists('log_activity')) {
    function log_activity(string $activity, string $description = '', ?int $userId = null): void
    {
        db_connect()->table('activity_logs')->insert([
            'user_id'     => $userId ?? me('id'),
            'activity'    => $activity,
            'description' => $description,
            'ip_address'  => is_cli() ? '127.0.0.1' : service('request')->getIPAddress(),
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }
}

if (! function_exists('poster_url')) {
    function poster_url(?string $poster): string
    {
        return base_url($poster ?: 'img/events/hero-crowd.jpg');
    }
}

if (! function_exists('qr_svg')) {
    /** QR sebagai data URI SVG (endroid/qr-code), dipakai di halaman dan PDF. */
    function qr_svg(string $token, int $size = 220, bool $png = false): string
    {
        $qr = new \Endroid\QrCode\Builder\Builder(
            writer: $png ? new \Endroid\QrCode\Writer\PngWriter() : new \Endroid\QrCode\Writer\SvgWriter(),
            data: $token,
            size: $size,
            margin: 8,
        );

        return $qr->build()->getDataUri();
    }
}

if (! function_exists('stock_left')) {
    function stock_left(array $tc): int
    {
        return max(0, (int) $tc['quota'] - (int) $tc['reserved_qty'] - (int) $tc['sold_qty']);
    }
}
