<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>Profil<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $errs = session('errors') ?? []; ?>
<div class="title-row"><div><h1>Profil</h1><p class="sub">Data ini mengisi otomatis formulir pemesan saat checkout.</p></div></div>
<div class="grid top">
  <form class="panel" style="grid-column: span 7" method="post" action="<?= site_url('my/profile') ?>">
    <?= csrf_field() ?>
    <header><h2>Data diri</h2></header>
    <div class="form-grid">
      <div class="field full"><label for="n">Nama lengkap</label><input class="input" id="n" name="name" value="<?= esc(old('name', $u['name'])) ?>" required><?php if (isset($errs['name'])): ?><span class="err"><?= esc($errs['name']) ?></span><?php endif ?></div>
      <div class="field"><label for="e">Email</label><input class="input" id="e" type="email" name="email" value="<?= esc(old('email', $u['email'])) ?>" required><?php if (isset($errs['email'])): ?><span class="err"><?= esc($errs['email']) ?></span><?php endif ?></div>
      <div class="field"><label for="p">Nomor HP</label><input class="input" id="p" type="tel" name="phone" value="<?= esc(old('phone', $u['phone'])) ?>"><?php if (isset($errs['phone'])): ?><span class="err"><?= esc($errs['phone']) ?></span><?php endif ?></div>
    </div>
    <div class="form-actions"><button class="btn primary" type="submit">Simpan</button></div>
  </form>
  <form class="panel" style="grid-column: span 5" method="post" action="<?= site_url('my/profile/password') ?>">
    <?= csrf_field() ?>
    <header><h2>Ganti password</h2></header>
    <div class="form-grid">
      <div class="field full"><label for="c">Password lama</label><input class="input" id="c" type="password" name="current" autocomplete="current-password" required></div>
      <div class="field full"><label for="pw">Password baru</label><input class="input" id="pw" type="password" name="password" autocomplete="new-password" required aria-describedby="pwh"><span class="hint" id="pwh">Minimal 8 karakter.</span></div>
      <div class="field full"><label for="cf">Ulangi password baru</label><input class="input" id="cf" type="password" name="confirm" autocomplete="new-password" required></div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Ganti password</button></div>
  </form>
</div>
<?= $this->endSection() ?>
