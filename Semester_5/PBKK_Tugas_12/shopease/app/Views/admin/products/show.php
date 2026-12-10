<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('konten') ?>
<?php $admin = peran() === 'admin'; ?>
<div class="se-dash-head" data-enter>
    <div>
        <a class="se-back" href="<?= base_url('admin/products') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke daftar</a>
        <h1 class="se-h1 se-h1--dash"><?= esc($item['name']) ?></h1>
        <p class="se-lead">/produk/<?= esc($item['slug']) ?></p>
    </div>
    <div class="se-btn-row">
        <a class="btn btn-shop-2" href="<?= base_url('produk/' . $item['slug']) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Lihat di toko</a>
        <a class="btn btn-shop" href="<?= base_url('admin/products/edit/' . $item['id_product']) ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Ubah produk</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-5 order-xl-2">
        <div class="se-panel">
            <h2 class="se-h3">Data produk</h2>
            <dl class="se-facts">
                <div><dt>Kategori</dt><dd><?= esc($item['category_name']) ?></dd></div>
                <div><dt>Harga</dt><dd><?= rupiah((float) $item['price']) ?></dd></div>
                <div><dt>Stok</dt><dd><span class="se-qty se-qty--<?= kelas_stok($item['stock']) ?>"><?= (int) $item['stock'] ?></span></dd></div>
                <div><dt>Status</dt><dd><span class="se-status se-status--<?= esc($item['status']) ?>"><?= label_status($item['status']) ?></span></dd></div>
                <div><dt>Dibuat</dt><dd><?= esc(date('d-m-Y H:i', strtotime($item['created_at']))) ?></dd></div>
                <div><dt>Diubah</dt><dd><?= esc(date('d-m-Y H:i', strtotime($item['updated_at']))) ?></dd></div>
            </dl>
            <?php if ($item['description']): ?><p class="se-body mt-3 mb-0"><?= nl2br(esc($item['description'])) ?></p><?php endif ?>
            <?php if ($admin): ?>
                <form class="mt-4" action="<?= base_url('admin/products/delete/' . $item['id_product']) ?>" method="post" data-confirm="Hapus produk <?= esc($item['name']) ?> beserta semua gambarnya?">
                    <?= csrf_field() ?>
                    <button class="se-act se-act--danger" type="submit"><i class="bi bi-trash" aria-hidden="true"></i> Hapus produk ini</button>
                </form>
            <?php endif ?>
        </div>
    </div>

    <div class="col-xl-7 order-xl-1">
        <div class="se-panel">
            <div class="d-flex justify-content-between align-items-baseline gap-3 mb-3">
                <h2 class="se-h3 m-0">Galeri</h2>
                <span class="se-muted"><?= count($gambar) ?> dari <?= \App\Libraries\ProductUpload::MAX_PER_ITEM ?> gambar</span>
            </div>
            <?php if ($gambar === []): ?>
                <div class="se-empty se-empty--sm">
                    <i class="bi bi-image" aria-hidden="true"></i>
                    <p class="se-muted mb-0">Belum ada gambar. Tambahkan lewat <a class="se-link" href="<?= base_url('admin/products/edit/' . $item['id_product']) ?>">ubah produk</a>.</p>
                </div>
            <?php else: ?>
                <ul class="se-galeri">
                    <?php foreach ($gambar as $g): ?>
                        <li class="se-galeri__item<?= $g['is_primary'] ? ' is-primary' : '' ?>">
                            <img src="<?= gambar_produk($g['image']) ?>" width="400" height="300" alt="Gambar <?= esc($item['name']) ?>" loading="lazy">
                            <?php if ($g['is_primary']): ?><span class="se-galeri__badge"><i class="bi bi-star-fill" aria-hidden="true"></i> Utama</span><?php endif ?>
                            <div class="se-galeri__bar">
                                <span class="se-galeri__name" title="<?= esc($g['image']) ?>"><?= esc($g['image']) ?></span>
                                <div class="se-actions">
                                    <?php if (! $g['is_primary']): ?>
                                        <form action="<?= base_url('admin/images/primary/' . $g['id_image']) ?>" method="post">
                                            <?= csrf_field() ?>
                                            <button class="se-act" type="submit"><i class="bi bi-star" aria-hidden="true"></i> Jadikan utama</button>
                                        </form>
                                    <?php endif ?>
                                    <?php if ($admin): ?>
                                        <form action="<?= base_url('admin/images/delete/' . $g['id_image']) ?>" method="post" data-confirm="Hapus gambar ini?">
                                            <?= csrf_field() ?>
                                            <button class="se-act se-act--danger" type="submit" aria-label="Hapus gambar"><i class="bi bi-trash" aria-hidden="true"></i> Hapus</button>
                                        </form>
                                    <?php endif ?>
                                </div>
                            </div>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
