<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('konten') ?>
<?php
$ubah = $item !== null;
$aksi = $ubah ? 'admin/products/update/' . $item['id_product'] : 'admin/products/store';
$nilai = static fn (string $k, $awal = '') => old($k, $item[$k] ?? $awal);
$err = static fn (string $k) => $galat[$k] ?? null;
$sisa = \App\Libraries\ProductUpload::MAX_PER_ITEM - count($gambar);
?>
<div class="se-dash-head" data-enter>
    <div>
        <a class="se-back" href="<?= $ubah ? base_url('admin/products/detail/' . $item['id_product']) : base_url('admin/products') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> <?= $ubah ? 'Kembali ke detail' : 'Kembali ke daftar' ?></a>
        <h1 class="se-h1 se-h1--dash"><?= $ubah ? 'Ubah ' . esc($item['name']) : 'Tambah produk' ?></h1>
    </div>
</div>

<?php if ($galat !== []): ?>
    <div class="se-alert se-alert--err mb-4" role="alert">
        <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
        <span><?= esc($galat['umum'] ?? 'Ada ' . count($galat) . ' isian yang perlu diperbaiki. Lihat pesan merah di bawah.') ?></span>
    </div>
<?php endif ?>

<form class="se-pform" action="<?= base_url($aksi) ?>" method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-xl-7">
            <div class="se-panel">
                <h2 class="se-h3">Data produk</h2>
                <div class="mb-3">
                    <label class="se-label" for="name">Nama produk</label>
                    <input class="form-control se-input<?= $err('name') ? ' is-invalid' : '' ?>" id="name" name="name" value="<?= esc($nilai('name')) ?>" maxlength="150" required<?= $err('name') ? ' aria-describedby="name-err"' : '' ?>>
                    <?php if ($err('name')): ?><div class="invalid-feedback" id="name-err"><?= esc($err('name')) ?></div><?php endif ?>
                </div>
                <div class="mb-3">
                    <label class="se-label" for="id_category">Kategori</label>
                    <select class="form-select se-input<?= $err('id_category') ? ' is-invalid' : '' ?>" id="id_category" name="id_category" required<?= $err('id_category') ? ' aria-describedby="cat-err"' : '' ?>>
                        <option value="">Pilih kategori</option>
                        <?php foreach ($kategori as $k): ?>
                            <option value="<?= $k['id_category'] ?>"<?= (string) $nilai('id_category') === (string) $k['id_category'] ? ' selected' : '' ?>><?= esc($k['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                    <?php if ($err('id_category')): ?><div class="invalid-feedback" id="cat-err"><?= esc($err('id_category')) ?></div><?php endif ?>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="se-label" for="price">Harga (Rp)</label>
                        <input class="form-control se-input<?= $err('price') ? ' is-invalid' : '' ?>" id="price" name="price" inputmode="numeric" value="<?= esc((string) old('price', $item ? (string) (int) $item['price'] : '')) ?>" placeholder="475000" required<?= $err('price') ? ' aria-describedby="price-err"' : '' ?>>
                        <?php if ($err('price')): ?><div class="invalid-feedback" id="price-err"><?= esc($err('price')) ?></div><?php endif ?>
                    </div>
                    <div class="col-sm-6">
                        <label class="se-label" for="stock">Stok</label>
                        <input class="form-control se-input<?= $err('stock') ? ' is-invalid' : '' ?>" id="stock" name="stock" type="number" min="0" step="1" value="<?= esc((string) $nilai('stock', '0')) ?>" required<?= $err('stock') ? ' aria-describedby="stock-err"' : '' ?>>
                        <?php if ($err('stock')): ?><div class="invalid-feedback" id="stock-err"><?= esc($err('stock')) ?></div><?php endif ?>
                    </div>
                </div>
                <fieldset class="mb-3">
                    <legend class="se-label">Status</legend>
                    <div class="se-seg">
                        <?php foreach (\App\Models\ProductModel::STATUS as $v => $t): ?>
                            <input type="radio" class="btn-check" name="status" id="status-<?= $v ?>" value="<?= $v ?>"<?= $nilai('status', 'tersedia') === $v ? ' checked' : '' ?>>
                            <label class="se-seg__opt" for="status-<?= $v ?>"><?= $t ?></label>
                        <?php endforeach ?>
                    </div>
                    <?php if ($err('status')): ?><div class="invalid-feedback d-block"><?= esc($err('status')) ?></div><?php endif ?>
                </fieldset>
                <div>
                    <label class="se-label" for="description">Deskripsi <span class="se-optional">(boleh kosong)</span></label>
                    <textarea class="form-control se-input<?= $err('description') ? ' is-invalid' : '' ?>" id="description" name="description" rows="5" maxlength="5000"><?= esc((string) $nilai('description')) ?></textarea>
                    <?php if ($err('description')): ?><div class="invalid-feedback"><?= esc($err('description')) ?></div><?php endif ?>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="se-panel">
                <h2 class="se-h3">Gambar</h2>
                <?php if ($ubah && $gambar !== []): ?>
                    <p class="se-note mt-0 mb-3"><?= count($gambar) ?> gambar sudah tersimpan. Atur gambar utama atau hapus gambar di <a class="se-link" href="<?= base_url('admin/products/detail/' . $item['id_product']) ?>">halaman detail</a>.</p>
                <?php endif ?>
                <label class="se-drop<?= $err('images') ? ' is-invalid' : '' ?>" for="images">
                    <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>
                    <span class="se-drop__title">Pilih gambar</span>
                    <span class="se-drop__hint">JPG, PNG, atau WEBP. Maksimal 2 MB per berkas, 3 berkas sekali simpan<?= $ubah ? ', sisa ' . max(0, $sisa) . ' slot' : '' ?>.</span>
                </label>
                <input class="visually-hidden" type="file" id="images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple data-preview="#pratinjau"<?= $err('images') ? ' aria-describedby="img-err"' : '' ?>>
                <?php if ($err('images')): ?><div class="invalid-feedback d-block" id="img-err"><?= esc($err('images')) ?></div><?php endif ?>
                <ul class="se-preview" id="pratinjau" aria-live="polite"></ul>
                <p class="se-note">Gambar pertama jadi gambar utama bila produk belum punya gambar utama.</p>
            </div>
        </div>
    </div>

    <div class="se-formbar">
        <a class="btn btn-shop-2" href="<?= base_url('admin/products') ?>">Batal</a>
        <button class="btn btn-shop" type="submit"><?= $ubah ? 'Simpan perubahan' : 'Simpan produk' ?></button>
    </div>
</form>
<?= $this->endSection() ?>
