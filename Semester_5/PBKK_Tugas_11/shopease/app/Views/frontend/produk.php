<?= $this->extend('layouts/main') ?>

<?= $this->section('konten') ?>

<section class="se-page-head se-page-head--short" data-enter>
    <div class="container-xl se-wrap">
        <p class="se-pill"><?= count($produk) ?> barang tersedia</p>
        <h1 class="se-h1">Semua produk ShopEase</h1>
        <p class="se-lead">Tas, sepatu, jam, dan perlengkapan meja. Harga sudah termasuk pajak.</p>
    </div>
</section>

<section class="se-section se-section--tight" aria-label="Daftar produk">
    <div class="container-xl se-wrap">
        <div class="row g-3 g-lg-4">
            <?php foreach ($produk as $p): ?>
                <div class="col-6 col-lg-3">
                    <?= view('frontend/_kartu_produk', ['p' => $p]) ?>
                </div>
            <?php endforeach ?>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
