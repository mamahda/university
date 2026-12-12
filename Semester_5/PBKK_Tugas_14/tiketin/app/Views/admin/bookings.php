<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>Pesanan<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $total = array_sum(array_map(static fn ($r) => $r['status'] === 'Paid' ? (float) $r['total_amount'] : 0, $rows)); ?>
<div class="title-row"><div><h1>Pesanan</h1><p class="sub"><?= count($rows) ?> pesanan ditampilkan<?= $rows ? ', ' . rupiah($total) . ' dari yang lunas' : '' ?>.</p></div></div>
<nav class="tabs" aria-label="Status">
  <?php foreach (['' => 'Semua', 'Pending' => 'Menunggu bayar', 'Paid' => 'Lunas', 'Expired' => 'Kedaluwarsa', 'Cancelled' => 'Dibatalkan'] as $k => $v): ?>
    <a href="<?= site_url('admin/bookings') . '?' . http_build_query(array_filter(['status' => $k, 'event' => $event, 'q' => $q])) ?>" aria-selected="<?= ($status ?? '') === $k ? 'true' : 'false' ?>"><?= $v ?></a>
  <?php endforeach ?>
</nav>
<form class="toolbar" method="get"><?php if ($status): ?><input type="hidden" name="status" value="<?= esc($status) ?>"><?php endif ?>
  <label class="sr" for="bq">Cari</label><input class="input search-input" id="bq" type="search" name="q" value="<?= esc($q) ?>" placeholder="Kode booking, nama, atau email">
  <label class="sr" for="be">Acara</label><select class="input" id="be" name="event"><option value="">Semua acara</option><?php foreach ($events as $ev): ?><option value="<?= $ev['id'] ?>" <?= $event == $ev['id'] ? 'selected' : '' ?>><?= esc($ev['event_name']) ?></option><?php endforeach ?></select>
  <button class="btn">Terapkan</button></form>
<?php if (! $rows): ?><div class="empty">Tidak ada pesanan yang cocok dengan filter ini.</div><?php else: ?>
<div class="table-wrap"><table class="stack">
  <thead><tr><th>Pemesan</th><th>Acara</th><th>Kode</th><th>Dipesan</th><th class="n">Tiket</th><th class="n">Total</th><th>Status</th></tr></thead>
  <tbody><?php foreach ($rows as $r): ?>
    <tr>
      <td><a class="id" href="<?= site_url('admin/bookings/' . $r['booking_code']) ?>"><?= esc($r['buyer_name']) ?></a><span class="meta-line"><?= esc($r['buyer_email']) ?></span></td>
      <td class="hide-sm"><span class="truncate" style="display:block"><?= esc($r['event_name']) ?></span></td>
      <td class="hide-sm num"><?= esc($r['booking_code']) ?></td>
      <td class="hide-sm"><?= date('d/m/Y H:i', strtotime($r['booking_date'])) ?></td>
      <td class="n num hide-sm"><?= (int) $r['qty'] ?></td>
      <td class="n num"><?= rupiah($r['total_amount']) ?></td>
      <td><?= status_pill($r['status']) ?></td>
    </tr>
  <?php endforeach ?></tbody>
</table></div>
<?php endif ?>
<?= $this->endSection() ?>
