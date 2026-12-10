<?= $this->extend('layouts/main') ?>

<?= $this->section('konten') ?>
<?php
$utama = $gambar[0] ?? null;
$bisaBeli = $item['status'] === 'tersedia' && (int) $item['stock'] > 0;
?>
<section class="se-section se-pdp">
    <div class="container-xl se-wrap">
        <nav class="se-crumb" aria-label="Lokasi halaman">
            <a href="<?= base_url('produk') ?>">Produk</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <a href="<?= base_url('produk?kategori=' . $item['id_category']) ?>"><?= esc($item['category_name']) ?></a>
        </nav>
        <div class="row g-4 g-lg-5">
            <div class="col-lg-7">
                <div class="se-gallery" data-gallery>
                    <div class="se-gallery__main">
                        <?php if ($utama): ?>
                            <img src="<?= gambar_produk($utama['image']) ?>" width="800" height="600" alt="<?= esc($item['name']) ?>" data-gallery-main>
                        <?php else: ?>
                            <span class="se-noimg" aria-hidden="true"><i class="bi bi-image"></i></span>
                        <?php endif ?>
                    </div>
                    <?php if (count($gambar) > 1): ?>
                        <div class="se-gallery__thumbs">
                            <?php foreach ($gambar as $i => $g): ?>
                                <button type="button" class="se-gallery__thumb<?= $i === 0 ? ' active' : '' ?>" data-src="<?= gambar_produk($g['image']) ?>" aria-label="Lihat foto <?= $i + 1 ?>"<?= $i === 0 ? ' aria-pressed="true"' : ' aria-pressed="false"' ?>>
                                    <img src="<?= gambar_produk($g['image']) ?>" width="160" height="120" alt="" loading="lazy">
                                </button>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>
                </div>
            </div>
            <div class="col-lg-5">
                <p class="se-card__cat mb-2"><?= esc($item['category_name']) ?></p>
                <h1 class="se-h1 se-h1--pdp"><?= esc($item['name']) ?></h1>
                <p class="se-pdp__price"><?= rupiah((float) $item['price']) ?></p>
                <p class="se-stock se-stock--<?= $bisaBeli ? kelas_stok($item['stock']) : 'empty' ?>">
                    <?php if (! $bisaBeli): ?>Stok habis
                    <?php elseif ((int) $item['stock'] <= 5): ?>Tinggal <?= (int) $item['stock'] ?> barang
                    <?php else: ?>Stok <?= (int) $item['stock'] ?> barang<?php endif ?>
                </p>
                <?php if ($item['description']): ?><p class="se-body"><?= nl2br(esc($item['description'])) ?></p><?php endif ?>
                <div class="se-btn-row mt-4">
                    <a class="btn btn-shop btn-lg<?= $bisaBeli ? '' : ' disabled' ?>" href="<?= base_url('contact') ?>"<?= $bisaBeli ? '' : ' aria-disabled="true" tabindex="-1"' ?>>Tanya stok lewat kontak</a>
                </div>
                <p class="se-note">Dikirim dari Surabaya dalam satu hari kerja. Retur 7 hari.</p>
            </div>
        </div>

        <?php if ($lain !== []): ?>
            <h2 class="se-h3 mt-5 mb-3">Produk lain di <?= esc($item['category_name']) ?></h2>
            <div class="row g-3 g-lg-4">
                <?php foreach ($lain as $p): ?>
                    <div class="col-6 col-lg-3"><?= view('frontend/_kartu_produk', ['p' => $p]) ?></div>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>
<?= $this->endSection() ?>
