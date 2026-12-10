<!doctype html>
<html lang="id" data-type="product">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= esc($title ?? 'ShopEase') ?></title>
    <meta name="description" content="Masuk atau daftar akun ShopEase untuk memesan tas, sepatu, dan aksesori.">
    <meta name="theme-color" content="#ffffff">
    <link rel="icon" href="<?= aset('favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= aset('fonts/fonts.css') ?>">
    <link rel="stylesheet" href="<?= aset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= aset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= aset('css/shopease.css') ?>">
</head>
<body class="se-auth-body">
<div class="se-auth">
    <section class="se-auth__form" data-enter>
        <div class="se-auth__top">
            <a class="se-brand" href="<?= base_url() ?>"><span class="se-mark" aria-hidden="true"></span>ShopEase</a>
            <a class="se-link" href="<?= base_url() ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke toko</a>
        </div>
        <div class="se-auth__inner">
            <?= $this->renderSection('form') ?>
        </div>
        <p class="se-auth__foot">&copy; <?= date('Y') ?> ShopEase. Toko fiktif untuk praktikum PBKK.</p>
    </section>

    <aside class="se-auth__panel" aria-label="Tiga peran akun ShopEase">
        <div class="se-auth__panel-inner">
            <p class="se-band__label">Satu akun, tiga peran</p>
            <h2 class="se-auth__panel-title">Halaman yang terbuka mengikuti peran akunmu.</h2>

            <div class="se-member se-member--customer">
                <div class="se-member__head"><span class="se-mark se-mark--inv" aria-hidden="true"></span>ShopEase <span class="se-member__role">Customer</span></div>
                <p class="se-member__name">Untuk pembeli</p>
                <p class="se-member__line">Beranda, katalog, dan profil akun. Semua akun baru mulai di sini.</p>
            </div>
            <div class="se-member se-member--operator">
                <div class="se-member__head"><span class="se-mark se-mark--inv" aria-hidden="true"></span>ShopEase <span class="se-member__role">Operator</span></div>
                <p class="se-member__name">Untuk tim layanan</p>
                <p class="se-member__line">Dashboard operator berisi daftar pelanggan terbaru.</p>
            </div>
            <div class="se-member se-member--admin">
                <div class="se-member__head"><span class="se-mark se-mark--inv" aria-hidden="true"></span>ShopEase <span class="se-member__role">Admin</span></div>
                <p class="se-member__name">Untuk pengelola toko</p>
                <p class="se-member__line">Dashboard admin dengan jumlah dan daftar semua pengguna.</p>
            </div>
        </div>
    </aside>
</div>
<script src="<?= aset('js/shopease.js') ?>"></script>
</body>
</html>
