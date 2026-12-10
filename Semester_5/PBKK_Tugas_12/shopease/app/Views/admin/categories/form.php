<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('konten') ?>
<?php
$ubah = $item !== null;
$err  = static fn (string $k) => $galat[$k] ?? null;
?>
<div class="se-dash-head" data-enter>
    <div>
        <a class="se-back" href="<?= base_url('admin/categories') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke kategori</a>
        <h1 class="se-h1 se-h1--dash"><?= $ubah ? 'Ubah kategori ' . esc($item['name']) : 'Tambah kategori' ?></h1>
    </div>
</div>

<form class="se-panel se-panel--narrow" action="<?= base_url($ubah ? 'admin/categories/update/' . $item['id_category'] : 'admin/categories/store') ?>" method="post" novalidate>
    <?= csrf_field() ?>
    <div class="mb-3">
        <label class="se-label" for="name">Nama kategori</label>
        <input class="form-control se-input<?= $err('name') ? ' is-invalid' : '' ?>" id="name" name="name" value="<?= esc((string) old('name', $item['name'] ?? '')) ?>" maxlength="100" required<?= $err('name') ? ' aria-describedby="name-err"' : '' ?>>
        <?php if ($err('name')): ?><div class="invalid-feedback" id="name-err"><?= esc($err('name')) ?></div><?php endif ?>
        <p class="se-note">Slug dibuat otomatis dari nama.</p>
    </div>
    <div class="mb-4">
        <label class="se-label" for="description">Deskripsi <span class="se-optional">(boleh kosong)</span></label>
        <textarea class="form-control se-input<?= $err('description') ? ' is-invalid' : '' ?>" id="description" name="description" rows="3" maxlength="1000"><?= esc((string) old('description', $item['description'] ?? '')) ?></textarea>
        <?php if ($err('description')): ?><div class="invalid-feedback"><?= esc($err('description')) ?></div><?php endif ?>
    </div>
    <div class="se-formbar se-formbar--in">
        <a class="btn btn-shop-2" href="<?= base_url('admin/categories') ?>">Batal</a>
        <button class="btn btn-shop" type="submit"><?= $ubah ? 'Simpan perubahan' : 'Simpan kategori' ?></button>
    </div>
</form>
<?= $this->endSection() ?>
