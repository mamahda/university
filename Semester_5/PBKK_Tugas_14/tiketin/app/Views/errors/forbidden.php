<?= $this->extend('layouts/public') ?>
<?= $this->section('title') ?>Akses ditolak · TIKETIN<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="bar"><?= view('partials/nav') ?></div>
<main id="isi" class="page-head" style="min-height:60svh">
  <h1>403</h1>
  <p>Halaman ini bukan untuk peran Anda (<?= esc(me('role') ?? 'tamu') ?>). Kembali ke <a class="link" href="<?= site_url('dashboard') ?>">beranda akun Anda</a>.</p>
</main>
<?= $this->endSection() ?>
