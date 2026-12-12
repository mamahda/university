<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?><?= $u ? 'Ubah akun' : 'Tambah akun' ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $errs = session('errors') ?? []; $err = static fn ($f) => isset($errs[$f]) ? '<span class="err">' . esc($errs[$f]) . '</span>' : ''; ?>
<div class="crumb"><a href="<?= site_url('admin/users') ?>">Pengguna</a><span>/</span><span><?= $u ? esc($u['name']) : 'Akun baru' ?></span></div>
<div class="title-row"><div><h1><?= $u ? 'Ubah akun' : 'Tambah akun' ?></h1></div></div>
<form class="panel" style="max-width:760px" method="post" action="<?= site_url('admin/users/save') ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?? '' ?>">
  <div class="form-grid">
    <div class="field full"><label for="n">Nama</label><input class="input" id="n" name="name" required value="<?= esc(old('name', $u['name'] ?? '')) ?>"><?= $err('name') ?></div>
    <div class="field"><label for="e">Email</label><input class="input" id="e" type="email" name="email" required value="<?= esc(old('email', $u['email'] ?? '')) ?>"><?= $err('email') ?></div>
    <div class="field"><label for="p">Nomor HP</label><input class="input" id="p" type="tel" name="phone" value="<?= esc(old('phone', $u['phone'] ?? '')) ?>"><?= $err('phone') ?></div>
    <div class="field"><label for="r">Peran</label><select class="input" id="r" name="role_id">
      <?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>" <?= (int) old('role_id', $u['role_id'] ?? 4) === (int) $r['id'] ? 'selected' : '' ?>><?= esc(ucfirst($r['role_name'])) ?> — <?= esc($r['description']) ?></option><?php endforeach ?>
    </select></div>
    <div class="field"><label for="pw">Password<?= $u ? ' baru' : '' ?></label><input class="input" id="pw" type="password" name="password" autocomplete="new-password" <?= $u ? '' : 'required' ?> aria-describedby="pwh"><span class="hint" id="pwh"><?= $u ? 'Kosongkan jika tidak diganti. ' : '' ?>Minimal 8 karakter.</span><?= $err('password') ?></div>
  </div>
  <div class="form-actions"><button class="btn primary" type="submit">Simpan</button><a class="btn ghost" href="<?= site_url('admin/users') ?>">Batal</a></div>
</form>
<?= $this->endSection() ?>
