<!doctype html>
<html lang="id" data-type="product">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= esc($title ?? 'ShopEase') ?></title>
    <meta name="description" content="<?= esc($deskripsi ?? 'ShopEase menjual tas, sepatu, jam, dan aksesori harian secara online, dengan retur 7 hari.') ?>">
    <meta name="page-type" content="product">
    <meta name="site-kind" content="other">
    <meta name="theme-color" content="#ffffff">
    <link rel="icon" href="<?= aset('favicon.svg') ?>" type="image/svg+xml">

    <link rel="stylesheet" href="<?= aset('fonts/fonts.css') ?>">
    <link rel="stylesheet" href="<?= aset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= aset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= aset('css/shopease.css') ?>">
</head>
<body>
<!-- taste-skill deal: kind product · palette white-signal-red · type fraunces/figtree · radius soft · hero product
     · nav-mega (disederhanakan) · footer-columns · close-type · rhythm dark-band · buttons solid · mark ring · moment word-highlight -->
<header class="se-nav">
    <nav class="navbar navbar-expand-lg h-100" aria-label="Menu utama">
        <div class="container-xl se-wrap">
            <a class="skip-link" href="#isi">Lewati ke isi</a>
            <a class="navbar-brand se-brand" href="<?= base_url() ?>">
                <span class="se-mark" aria-hidden="true"></span>ShopEase
            </a>
            <button class="navbar-toggler se-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama"
                    aria-controls="menuUtama" aria-expanded="false" aria-label="Buka menu">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>
            <div class="collapse navbar-collapse" id="menuUtama">
                <ul class="navbar-nav ms-lg-auto me-lg-4">
                    <li class="nav-item"><a class="nav-link<?= menu_aktif('home', $halaman) ?>" href="<?= base_url() ?>"<?= $halaman === 'home' ? ' aria-current="page"' : '' ?>>Home</a></li>
                    <li class="nav-item"><a class="nav-link<?= menu_aktif('about', $halaman) ?>" href="<?= base_url('about') ?>"<?= $halaman === 'about' ? ' aria-current="page"' : '' ?>>About</a></li>
                    <li class="nav-item"><a class="nav-link<?= menu_aktif('contact', $halaman) ?>" href="<?= base_url('contact') ?>"<?= $halaman === 'contact' ? ' aria-current="page"' : '' ?>>Contact</a></li>
                    <li class="nav-item"><a class="nav-link<?= menu_aktif('produk', $halaman) ?>" href="<?= base_url('produk') ?>"<?= $halaman === 'produk' ? ' aria-current="page"' : '' ?>>Produk</a></li>
                </ul>
                <?php if (sudah_login()): ?>
                    <div class="se-account">
                        <a class="se-account__link<?= menu_aktif('profil', $halaman) ?>" href="<?= peran() === 'customer' ? base_url('profil') : beranda_peran(peran()) ?>">
                            <span class="se-avatar" aria-hidden="true"><?= esc(inisial(session('name'))) ?></span>
                            <span class="se-account__name"><?= esc(session('name')) ?></span>
                            <span class="se-role se-role--<?= esc(peran()) ?>"><?= label_peran(peran()) ?></span>
                        </a>
                        <form action="<?= base_url('logout') ?>" method="post" class="m-0">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-shop-2">Keluar</button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="se-account">
                        <a class="se-link se-account__login<?= menu_aktif('login', $halaman) ?>" href="<?= base_url('login') ?>">Masuk</a>
                        <a href="<?= base_url('register') ?>" class="btn btn-shop">Daftar akun</a>
                    </div>
                <?php endif ?>
            </div>
        </div>
    </nav>
</header>

<main id="isi">
    <?= $this->include('partials/flash') ?>
    <?= $this->renderSection('konten') ?>
</main>

<footer class="se-footer">
    <div class="container-xl se-wrap">
        <div class="row g-4">
            <div class="col-12 col-lg-5">
                <a class="se-brand se-brand--footer" href="<?= base_url() ?>"><span class="se-mark" aria-hidden="true"></span>ShopEase</a>
                <p class="se-footer__line">Tas, sepatu, jam, dan aksesori harian. Dikemas di Sukolilo, Surabaya.</p>
            </div>
            <div class="col-6 col-lg-2 offset-lg-1">
                <h3 class="se-footer__head">Toko</h3>
                <ul class="list-unstyled se-footer__list">
                    <li><a href="<?= base_url('produk') ?>">Produk</a></li>
                    <li><a href="<?= base_url('about') ?>">About</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h3 class="se-footer__head">Bantuan</h3>
                <ul class="list-unstyled se-footer__list">
                    <li><a href="<?= base_url('contact') ?>">Contact</a></li>
                    <li><a href="<?= base_url('about') ?>#pegangan">Retur 7 hari</a></li>
                </ul>
            </div>
        </div>
        <div class="se-legal">
            <span>&copy; <?= date('Y') ?> ShopEase. Toko fiktif untuk praktikum PBKK.</span>
            <span>Foto produk via Wikimedia Commons dan Unsplash (CC BY, CC BY-SA, CC0).</span>
        </div>
    </div>
</footer>

<script src="<?= aset('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= aset('js/shopease.js') ?>"></script>
</body>
</html>
