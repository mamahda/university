<?php
/**
 * Potongan view: satu kartu produk dari tabel products.
 *
 * @var array $p baris dari ProductModel::filtered()
 */
$foto  = gambar_produk($p['thumbnail'] ?? null);
$habis = (int) $p['stock'] === 0 || $p['status'] !== 'tersedia';
?>
<article class="se-card">
    <a class="se-card__link" href="<?= base_url('produk/' . $p['slug']) ?>">
        <div class="se-card__photo">
            <?php if ($foto): ?>
                <img src="<?= $foto ?>" width="800" height="600" alt="<?= esc($p['name']) ?>" loading="lazy" decoding="async">
            <?php else: ?>
                <span class="se-noimg" aria-hidden="true"><i class="bi bi-image"></i></span>
            <?php endif ?>
            <?php if ($habis): ?><span class="se-card__flag">Stok habis</span><?php endif ?>
        </div>
        <div class="se-card__body">
            <span class="se-card__cat"><?= esc($p['category_name']) ?></span>
            <h3 class="se-card__title"><?= esc($p['name']) ?></h3>
            <span class="se-card__price"><?= rupiah((float) $p['price']) ?></span>
        </div>
    </a>
</article>
