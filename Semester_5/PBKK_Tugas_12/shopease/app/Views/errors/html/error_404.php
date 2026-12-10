<?php helper(['url', 'shop']); ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Halaman tidak ditemukan | ShopEase</title>
    <meta name="robots" content="noindex">
    <link rel="icon" href="<?= aset('favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= aset('fonts/fonts.css') ?>">
    <link rel="stylesheet" href="<?= aset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= aset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= aset('css/shopease.css') ?>">
</head>
<body class="se-404">
<main class="se-404__main" data-enter>
    <a class="se-brand" href="<?= base_url() ?>"><span class="se-mark" aria-hidden="true"></span>ShopEase</a>
    <p class="se-404__code" aria-hidden="true">404</p>
    <h1 class="se-h1">Halaman ini tidak ada di toko kami</h1>
    <p class="se-lead">Alamatnya mungkin salah ketik, atau barangnya sudah tidak dijual.</p>
    <div class="se-btn-row justify-content-center">
        <a href="<?= base_url() ?>" class="btn btn-shop btn-lg">Kembali ke Home</a>
        <a href="<?= base_url('produk') ?>" class="btn btn-shop-2 btn-lg">Lihat produk</a>
    </div>
</main>
<script src="<?= aset('js/shopease.js') ?>"></script>
</body>
</html>
