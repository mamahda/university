<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>Beranda petugas<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="title-row">
  <div><h1>Acara yang Anda jaga</h1><p class="sub">Anda hanya bisa memindai tiket untuk acara di daftar ini.</p></div>
  <?php if ($events): ?><div class="actions"><a class="btn primary" href="<?= site_url('admin/checkin') ?>">Mulai memindai</a></div><?php endif ?>
</div>
<?php if (! $events): ?><div class="empty">Belum ada acara yang ditugaskan. Minta penyelenggara menambahkan Anda sebagai petugas.</div><?php endif ?>
<div class="grid top">
  <?php foreach ($events as $e): $pct = $e['issued'] ? $e['used'] / $e['issued'] : 0; ?>
    <section class="panel" style="grid-column: span 6" aria-label="<?= esc($e['event_name']) ?>">
      <header><h2><?= esc($e['event_name']) ?></h2><span class="meta"><?= esc(tgl($e['event_date'])) ?><?= $e['event_date'] === date('Y-m-d') ? ' · hari ini' : '' ?></span></header>
      <p class="meta" style="margin-bottom:12px"><?= esc($e['venue']) ?></p>
      <p class="big-num num"><?= $e['used'] ?> <small>dari <?= $e['issued'] ?> pemegang tiket sudah masuk</small></p>
      <div class="progress" role="img" aria-label="<?= round($pct * 100) ?>% hadir"><span style="width:<?= round($pct * 100, 1) ?>%"></span></div>
      <div class="form-actions"><a class="btn" href="<?= site_url('admin/checkin?event=' . $e['id']) ?>">Pindai untuk acara ini</a></div>
    </section>
  <?php endforeach ?>
</div>
<?= $this->endSection() ?>
