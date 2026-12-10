<?= $this->extend('layouts/main') ?>

<?= $this->section('konten') ?>
<?php
$total  = $pager->getTotal();
$adaCari = $filter['q'] !== '' || $filter['kategori'] !== '';
?>
<section class="se-page-head se-page-head--short" data-enter>
    <div class="container-xl se-wrap">
        <p class="se-pill"><?= $total ?> produk<?= $adaCari ? ' cocok' : '' ?></p>
        <h1 class="se-h1">Semua produk ShopEase</h1>
        <p class="se-lead">Tas, sepatu, jam, dan perlengkapan meja. Harga sudah termasuk pajak.</p>
    </div>
</section>

<section class="se-section se-section--tight" aria-label="Daftar produk">
    <div class="container-xl se-wrap">
        <form class="se-search" action="<?= base_url('produk') ?>" method="get" role="search">
            <label class="visually-hidden" for="cariProduk">Cari nama produk</label>
            <div class="se-search__box">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input class="se-search__input" type="search" id="cariProduk" name="q" value="<?= esc($filter['q']) ?>" placeholder="Cari nama produk, misalnya kanvas" maxlength="100">
            </div>
            <?php if ($filter['kategori'] !== ''): ?><input type="hidden" name="kategori" value="<?= esc($filter['kategori']) ?>"><?php endif ?>
            <button class="btn btn-shop" type="submit">Cari</button>
        </form>

        <nav class="se-chips" aria-label="Kategori">
            <a class="se-chip<?= $filter['kategori'] === '' ? ' active' : '' ?>" href="<?= base_url('produk') . ($filter['q'] !== '' ? '?q=' . rawurlencode($filter['q']) : '') ?>">Semua</a>
            <?php foreach ($kategori as $k): ?>
                <?php $aktif = $filter['kategori'] === (string) $k['id_category']; ?>
                <a class="se-chip<?= $aktif ? ' active' : '' ?>"<?= $aktif ? ' aria-current="true"' : '' ?> href="<?= base_url('produk') . '?' . http_build_query(array_filter(['q' => $filter['q'], 'kategori' => $k['id_category']])) ?>"><?= esc($k['name']) ?> <span><?= $k['total_products'] ?></span></a>
            <?php endforeach ?>
        </nav>

        <?php if ($produk === []): ?>
            <div class="se-empty">
                <i class="bi bi-search" aria-hidden="true"></i>
                <p class="se-h3">Tidak ada produk yang cocok</p>
                <p class="se-muted">Coba kata lain, atau <a class="se-link" href="<?= base_url('produk') ?>">lihat semua produk</a>.</p>
            </div>
        <?php else: ?>
            <div class="row g-3 g-lg-4">
                <?php foreach ($produk as $p): ?>
                    <div class="col-6 col-lg-3">
                        <?= view('frontend/_kartu_produk', ['p' => $p]) ?>
                    </div>
                <?php endforeach ?>
            </div>
            <?php if ($pager->getPageCount() > 1): ?><?= $pager->links('default', 'shopease') ?><?php endif ?>
        <?php endif ?>
    </div>
</section>
<?= $this->endSection() ?>
