<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= esc($title ?? 'Dashboard ShopEase') ?></title>
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#ffffff">
    <link rel="icon" href="<?= aset('favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= aset('fonts/fonts.css') ?>">
    <link rel="stylesheet" href="<?= aset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= aset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= aset('css/shopease.css') ?>">
</head>
<body class="se-dash-body">
<header class="se-dash-top">
    <button class="se-toggler d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#menuDashboard" aria-controls="menuDashboard" aria-label="Buka menu dashboard">
        <i class="bi bi-list" aria-hidden="true"></i>
    </button>
    <a class="se-brand" href="<?= base_url() ?>"><span class="se-mark" aria-hidden="true"></span>ShopEase</a>
    <div class="se-dash-top__user">
        <span class="se-avatar" aria-hidden="true"><?= esc(inisial(session('name'))) ?></span>
        <span class="se-account__name d-none d-sm-inline"><?= esc(session('name')) ?></span>
        <span class="se-role se-role--<?= esc(peran()) ?>"><?= label_peran(peran()) ?></span>
    </div>
</header>

<div class="se-dash">
    <aside class="offcanvas-lg offcanvas-start se-dash-side" tabindex="-1" id="menuDashboard" aria-labelledby="judulMenuDashboard">
        <div class="offcanvas-header">
            <p class="se-h3 m-0" id="judulMenuDashboard">Menu</p>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#menuDashboard" aria-label="Tutup menu"></button>
        </div>
        <div class="offcanvas-body se-dash-side__body">
            <p class="se-dash-side__label">Dashboard</p>
            <nav class="se-dash-nav" aria-label="Menu dashboard">
                <?php if (peran() === 'admin'): ?>
                    <a class="<?= menu_aktif('admin', $halaman) ?>" href="<?= base_url('admin') ?>"<?= $halaman === 'admin' ? ' aria-current="page"' : '' ?>><i class="bi bi-grid" aria-hidden="true"></i> Ringkasan pengguna</a>
                <?php endif ?>
                <?php if (peran() === 'operator'): ?>
                    <a class="<?= menu_aktif('operator', $halaman) ?>" href="<?= base_url('operator') ?>"<?= $halaman === 'operator' ? ' aria-current="page"' : '' ?>><i class="bi bi-headset" aria-hidden="true"></i> Ringkasan operator</a>
                <?php endif ?>
                <a href="<?= base_url('profil') ?>"><i class="bi bi-person" aria-hidden="true"></i> Profil akun</a>
            </nav>
            <p class="se-dash-side__label">Katalog</p>
            <nav class="se-dash-nav" aria-label="Menu katalog">
                <a class="<?= menu_aktif('dashboard', $halaman) ?>" href="<?= base_url('admin/dashboard') ?>"<?= $halaman === 'dashboard' ? ' aria-current="page"' : '' ?>><i class="bi bi-bar-chart" aria-hidden="true"></i> Dashboard produk</a>
                <a class="<?= menu_aktif('products', $halaman) ?>" href="<?= base_url('admin/products') ?>"<?= $halaman === 'products' ? ' aria-current="page"' : '' ?>><i class="bi bi-box-seam" aria-hidden="true"></i> Produk</a>
                <a class="<?= menu_aktif('categories', $halaman) ?>" href="<?= base_url('admin/categories') ?>"<?= $halaman === 'categories' ? ' aria-current="page"' : '' ?>><i class="bi bi-tags" aria-hidden="true"></i> Kategori</a>
                <a class="<?= menu_aktif('inventory', $halaman) ?>" href="<?= base_url('admin/inventory') ?>"<?= $halaman === 'inventory' ? ' aria-current="page"' : '' ?>><i class="bi bi-clipboard-data" aria-hidden="true"></i> Inventori</a>
            </nav>
            <p class="se-dash-side__label">Toko</p>
            <nav class="se-dash-nav" aria-label="Menu toko">
                <a href="<?= base_url() ?>"><i class="bi bi-house" aria-hidden="true"></i> Beranda</a>
                <a href="<?= base_url('produk') ?>"><i class="bi bi-bag" aria-hidden="true"></i> Produk</a>
            </nav>
            <form action="<?= base_url('logout') ?>" method="post" class="se-dash-side__out">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-shop-2 w-100"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Keluar</button>
            </form>
        </div>
    </aside>

    <main class="se-dash-main" id="isi">
        <?= $this->include('partials/flash') ?>
        <?= $this->renderSection('konten') ?>
    </main>
</div>

<script src="<?= aset('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= aset('js/shopease.js') ?>"></script>
</body>
</html>
