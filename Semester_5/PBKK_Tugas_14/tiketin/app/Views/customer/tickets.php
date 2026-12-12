<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>Tiket saya<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $up = array_filter($rows, static fn ($t) => $t['event_date'] >= date('Y-m-d')); $past = array_filter($rows, static fn ($t) => $t['event_date'] < date('Y-m-d')); ?>
<div class="title-row"><div><h1>Tiket saya</h1><p class="sub"><?= count(array_filter($up, static fn ($t) => $t['status'] === 'Valid')) ?> tiket siap dipakai. Setiap QR hanya bisa dipindai sekali.</p></div></div>
<?php if (! $rows): ?>
  <div class="empty">Belum ada tiket. Tiket terbit otomatis setelah pembayaran terverifikasi.</div>
<?php endif ?>
<?php if ($up): ?>
  <h2 style="font-size:16px;margin:8px 0 12px">Acara mendatang</h2>
  <div class="ticket-list"><?php foreach ($up as $t): ?><?= view('partials/ticket', ['t' => $t]) ?><?php endforeach ?></div>
<?php endif ?>
<?php if ($past): ?>
  <h2 style="font-size:16px;margin:32px 0 12px">Sudah lewat</h2>
  <div class="ticket-list"><?php foreach ($past as $t): ?><?= view('partials/ticket', ['t' => $t]) ?><?php endforeach ?></div>
<?php endif ?>
<?= $this->endSection() ?>
