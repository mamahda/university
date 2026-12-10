<?php
/**
 * Potongan view: satu kartu produk.
 *
 * @var array{nama: string, kategori: string, harga: int, foto: string, alt: string} $p
 */
$adaBesar = is_file(FCPATH . 'assets/img/' . $p['foto'] . '-960.jpg');
?>
<article class="se-card">
    <a class="se-card__link" href="<?= base_url('produk') ?>#<?= esc(url_title($p['nama'], '-', true)) ?>">
        <div class="se-card__photo">
            <img src="<?= aset('img/' . $p['foto'] . '-500.jpg') ?>"
                 <?php if ($adaBesar): ?>srcset="<?= aset('img/' . $p['foto'] . '-500.jpg') ?> 500w, <?= aset('img/' . $p['foto'] . '-960.jpg') ?> 960w"
                 sizes="(max-width: 991px) 50vw, 25vw"<?php endif ?>
                 width="500" height="375" alt="<?= esc($p['alt']) ?>" loading="lazy" decoding="async">
        </div>
        <div class="se-card__body">
            <span class="se-card__cat"><?= esc($p['kategori']) ?></span>
            <h3 class="se-card__title" id="<?= esc(url_title($p['nama'], '-', true)) ?>"><?= esc($p['nama']) ?></h3>
            <span class="se-card__price"><?= rupiah($p['harga']) ?></span>
        </div>
    </a>
</article>
