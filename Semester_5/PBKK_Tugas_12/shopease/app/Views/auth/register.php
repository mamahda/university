<?= $this->extend('layouts/auth') ?>

<?= $this->section('form') ?>
<?php
$galat = session('galat') ?? [];
$lama  = session('lama') ?? [];
$kolom = static function (string $nama) use ($galat): string {
    return isset($galat[$nama])
        ? 'class="form-control se-input is-invalid" aria-invalid="true" aria-describedby="galat-' . $nama . '"'
        : 'class="form-control se-input"';
};
$pesanGalat = static function (string $nama) use ($galat): string {
    return isset($galat[$nama]) ? '<div class="invalid-feedback" id="galat-' . $nama . '">' . esc($galat[$nama]) . '</div>' : '';
};
?>
<p class="se-pill">Daftar</p>
<h1 class="se-h1 se-h1--auth">Buat akun customer ShopEase</h1>
<p class="se-lead">Gratis, kurang dari satu menit. Sudah punya akun? <a class="se-link" href="<?= base_url('login') ?>">Masuk</a></p>

<?= $this->include('partials/flash_auth') ?>

<form action="<?= base_url('register') ?>" method="post" novalidate class="se-auth-form">
    <?= csrf_field() ?>

    <div class="row g-3">
        <div class="col-12">
            <label for="name" class="form-label se-label">Nama lengkap</label>
            <input type="text" id="name" name="name" autocomplete="name" value="<?= esc($lama['name'] ?? '') ?>" <?= $kolom('name') ?>>
            <?= $pesanGalat('name') ?>
        </div>
        <div class="col-12 col-md-6">
            <label for="email" class="form-label se-label">Email</label>
            <input type="email" id="email" name="email" autocomplete="email" value="<?= esc($lama['email'] ?? '') ?>" <?= $kolom('email') ?>>
            <?= $pesanGalat('email') ?>
        </div>
        <div class="col-12 col-md-6">
            <label for="phone" class="form-label se-label">Nomor HP <span class="se-optional">(boleh kosong)</span></label>
            <input type="tel" id="phone" name="phone" autocomplete="tel" inputmode="tel" value="<?= esc($lama['phone'] ?? '') ?>" <?= $kolom('phone') ?>>
            <?= $pesanGalat('phone') ?>
        </div>
        <div class="col-12">
            <label for="address" class="form-label se-label">Alamat pengiriman <span class="se-optional">(boleh kosong)</span></label>
            <textarea id="address" name="address" rows="2" autocomplete="street-address" <?= $kolom('address') ?>><?= esc($lama['address'] ?? '') ?></textarea>
            <?= $pesanGalat('address') ?>
        </div>
        <div class="col-12 col-md-6">
            <label for="password" class="form-label se-label">Password</label>
            <input type="password" id="password" name="password" autocomplete="new-password" <?= $kolom('password') ?>>
            <?= $pesanGalat('password') ?: '<div class="se-hint">Paling sedikit 8 karakter.</div>' ?>
        </div>
        <div class="col-12 col-md-6">
            <label for="password_confirm" class="form-label se-label">Ulangi password</label>
            <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" <?= $kolom('password_confirm') ?>>
            <?= $pesanGalat('password_confirm') ?>
        </div>
        <div class="col-12 pt-2">
            <button type="submit" class="btn btn-shop btn-lg w-100">Daftar akun</button>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
