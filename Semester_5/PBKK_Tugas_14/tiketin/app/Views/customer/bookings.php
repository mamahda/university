<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>Pesanan<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="title-row"><div><h1>Pesanan</h1><p class="sub">Semua pesanan atas akun ini, terbaru di atas.</p></div></div>
<nav class="tabs" aria-label="Status pesanan">
  <?php foreach (['' => 'Semua', 'Pending' => 'Menunggu bayar', 'Paid' => 'Lunas', 'Expired' => 'Kedaluwarsa', 'Cancelled' => 'Dibatalkan'] as $k => $v): ?>
    <a href="<?= site_url('my/bookings' . ($k ? '?status=' . $k : '')) ?>" aria-selected="<?= ($status ?? '') === $k ? 'true' : 'false' ?>"><?= $v ?></a>
  <?php endforeach ?>
</nav>
<?php if (! $rows): ?>
  <div class="empty">Tidak ada pesanan dengan status ini.</div>
<?php else: ?>
<div class="table-wrap"><table class="stack">
  <thead><tr><th>Acara</th><th>Kode booking</th><th>Dipesan</th><th class="n">Total</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><span class="id"><?= esc($r['event_name']) ?></span><span class="meta-line"><?= esc(tgl($r['event_date'])) ?></span></td>
      <td class="hide-sm num"><?= esc($r['booking_code']) ?></td>
      <td class="hide-sm"><?= esc(tgl($r['booking_date'], true)) ?></td>
      <td class="n num"><?= rupiah($r['total_amount']) ?></td>
      <td><?= status_pill($r['status']) ?></td>
      <td class="act"><a class="btn sm<?= $r['status'] === 'Pending' ? ' primary' : '' ?>" href="<?= site_url('my/bookings/' . $r['booking_code']) ?>"><?= $r['status'] === 'Pending' ? 'Bayar' : 'Detail' ?></a></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table></div>
<?php endif ?>
<?= $this->endSection() ?>
