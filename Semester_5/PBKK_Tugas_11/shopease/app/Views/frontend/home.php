<?= $this->extend('layouts/main') ?>

<?= $this->section('konten') ?>

<section class="se-hero" data-enter>
    <div class="container-xl se-wrap">
        <div class="row g-4 align-items-end se-hero__head">
            <div class="col-12 col-lg-7">
                <p class="se-pill">Selamat datang di ShopEase</p>
                <h1 class="se-h1">Toko online tas, sepatu, dan aksesori</h1>
            </div>
            <div class="col-12 col-lg-4 offset-lg-1">
                <p class="se-lead">Delapan barang harian yang kami pilih dan cek sendiri, harga mulai <?= rupiah(59000) ?>. Pesan hari ini, dikemas di Surabaya.</p>
                <div class="se-btn-row">
                    <a href="<?= base_url('produk') ?>" class="btn btn-shop btn-lg">Lihat produk</a>
                    <a href="<?= base_url('contact') ?>" class="btn btn-shop-2 btn-lg">Hubungi kami</a>
                </div>
            </div>
        </div>
    </div>
    <div class="se-hero__stage">
        <img src="<?= aset('img/photo-f61803610.jpg') ?>"
             srcset="<?= aset('img/photo-f61803610-960.jpg') ?> 960w, <?= aset('img/photo-f61803610-1280.jpg') ?> 1280w, <?= aset('img/photo-f61803610.jpg') ?> 1920w"
             sizes="100vw" width="1920" height="1280" fetchpriority="high" decoding="async"
             alt="Headphone over-ear hitam tergeletak di meja kayu">
    </div>
</section>

<section class="se-section" aria-labelledby="cara-belanja">
    <div class="container-xl se-wrap">
        <h2 class="se-h2" id="cara-belanja">Belanja di ShopEase. <span class="se-muted">Mudah, aman, nyaman.</span></h2>
        <div class="row g-4 se-points">
            <div class="col-12 col-md-4">
                <i class="bi bi-bag-check se-points__icon" aria-hidden="true"></i>
                <h3 class="se-h3">Mudah dipesan</h3>
                <p>Pilih barang, tulis alamat, lalu bayar lewat transfer bank atau dompet digital.</p>
            </div>
            <div class="col-12 col-md-4">
                <i class="bi bi-shield-check se-points__icon" aria-hidden="true"></i>
                <h3 class="se-h3">Aman sampai rumah</h3>
                <p>Setiap barang dicek dan dibungkus dua lapis sebelum kurir datang menjemput.</p>
            </div>
            <div class="col-12 col-md-4">
                <i class="bi bi-arrow-counterclockwise se-points__icon" aria-hidden="true"></i>
                <h3 class="se-h3">Nyaman ditukar</h3>
                <p>Ukuran tidak pas? Kirim balik dalam 7 hari, uang kembali utuh.</p>
            </div>
        </div>
    </div>
</section>

<section class="se-section se-section--alt" aria-labelledby="produk-pilihan">
    <div class="container-xl se-wrap">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 se-section__head">
            <h2 class="se-h2 mb-0" id="produk-pilihan">Produk pilihan minggu ini</h2>
            <a class="se-link" href="<?= base_url('produk') ?>">Lihat semua produk <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="row g-3 g-lg-4">
            <?php foreach ($unggulan as $p): ?>
                <div class="col-6 col-lg-3">
                    <?= view('frontend/_kartu_produk', ['p' => $p]) ?>
                </div>
            <?php endforeach ?>
        </div>
    </div>
</section>

<section class="se-section se-statement" aria-label="Cara kami memilih barang">
    <div class="container-xl se-wrap">
        <p class="se-statement__text" data-highlight>Kami menjual sedikit barang, supaya setiap pesanan sempat dicek, dikemas rapi, dan <strong>dikirim dalam satu hari kerja.</strong></p>
    </div>
</section>

<section class="se-close" aria-labelledby="ajakan">
    <div class="container-xl se-wrap">
        <h2 class="se-close__title" id="ajakan">Delapan barang, siap dikirim dari Surabaya.</h2>
        <a href="<?= base_url('produk') ?>" class="btn btn-shop btn-xl">Lihat produk</a>
    </div>
</section>

<?= $this->endSection() ?>
