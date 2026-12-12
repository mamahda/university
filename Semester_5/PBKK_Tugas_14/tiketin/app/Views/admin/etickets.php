<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>E-ticket<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $used = count(array_filter($rows, static fn ($r) => $r['status'] === 'Used')); ?>
<div class="title-row"><div><h1>E-ticket</h1><p class="sub"><?= count($rows) ?> tiket ditampilkan, <?= $used ?> sudah dipakai masuk.</p></div></div>
<form class="toolbar" method="get">
  <label class="sr" for="tq">Cari</label><input class="input search-input" id="tq" type="search" name="q" value="<?= esc($q) ?>" placeholder="Kode tiket atau nama peserta">
  <label class="sr" for="te">Acara</label><select class="input" id="te" name="event"><option value="">Semua acara</option><?php foreach ($events as $ev): ?><option value="<?= $ev['id'] ?>" <?= $event == $ev['id'] ? 'selected' : '' ?>><?= esc($ev['event_name']) ?></option><?php endforeach ?></select>
  <button class="btn">Terapkan</button></form>
<?php if (! $rows): ?><div class="empty">Tidak ada tiket yang cocok.</div><?php else: ?>
<div class="table-wrap"><table class="stack">
  <thead><tr><th>Peserta</th><th>Kode tiket</th><th>Acara</th><th>Terbit</th><th>Status</th><th></th></tr></thead>
  <tbody><?php foreach ($rows as $t): ?>
    <tr>
      <td><span class="id"><?= esc($t['attendee_name']) ?></span><span class="meta-line"><?= esc($t['ticket_name']) ?> · <a href="<?= site_url('admin/bookings/' . $t['booking_code']) ?>"><?= esc($t['booking_code']) ?></a></span></td>
      <td class="num"><?= esc($t['ticket_code']) ?></td>
      <td class="hide-sm"><span class="truncate" style="display:block"><?= esc($t['event_name']) ?></span></td>
      <td class="hide-sm"><?= date('d/m/Y H:i', strtotime($t['issued_at'])) ?></td>
      <td><?= status_pill($t['status']) ?></td>
      <td class="act"><?php if ($t['status'] === 'Valid'): ?><form method="post" action="<?= site_url('admin/e-tickets/' . $t['id'] . '/cancel') ?>" onsubmit="return confirm('Batalkan tiket <?= esc($t['ticket_code'], 'js') ?>? QR-nya tidak akan bisa dipakai masuk.')"><?= csrf_field() ?><button class="btn sm ghost danger">Batalkan</button></form><?php endif ?></td>
    </tr>
  <?php endforeach ?></tbody>
</table></div><?php endif ?>
<?= $this->endSection() ?>
