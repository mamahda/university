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
?>
<p class="se-pill">Masuk</p>
<h1 class="se-h1 se-h1--auth">Masuk ke akun ShopEase</h1>
<p class="se-lead">Pakai email dan password yang kamu daftarkan. Belum punya akun? <a class="se-link" href="<?= base_url('register') ?>">Daftar akun</a></p>

<?= $this->include('partials/flash_auth') ?>

<form action="<?= base_url('login') ?>" method="post" novalidate class="se-auth-form">
    <?= csrf_field() ?>

    <div class="mb-3">
        <label for="email" class="form-label se-label">Email</label>
        <input type="email" id="email" name="email" autocomplete="email" value="<?= esc($lama['email'] ?? '') ?>" <?= $kolom('email') ?>>
        <?php if (isset($galat['email'])): ?><div class="invalid-feedback" id="galat-email"><?= esc($galat['email']) ?></div><?php endif ?>
    </div>
    <div class="mb-3">
        <label for="password" class="form-label se-label">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" <?= $kolom('password') ?>>
        <?php if (isset($galat['password'])): ?><div class="invalid-feedback" id="galat-password"><?= esc($galat['password']) ?></div><?php endif ?>
    </div>
    <div class="form-check se-check mb-4">
        <input class="form-check-input" type="checkbox" value="1" id="remember" name="remember"<?= ! empty($lama['remember']) ? ' checked' : '' ?>>
        <label class="form-check-label" for="remember">Ingat saya selama 30 hari</label>
    </div>
    <button type="submit" class="btn btn-shop btn-lg w-100">Masuk</button>
</form>
<?= $this->endSection() ?>
