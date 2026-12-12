<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>Log aktivitas<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="title-row"><div><h1>Log aktivitas</h1><p class="sub">150 aktivitas terakhir: login, pesanan, pembayaran, check-in, dan perubahan data.</p></div></div>
<form class="toolbar" method="get"><label class="sr" for="lq">Cari</label><input class="input search-input" id="lq" type="search" name="q" value="<?= esc($q) ?>" placeholder="Cari aktivitas, keterangan, atau nama"><button class="btn">Cari</button></form>
<?php if (! $rows): ?><div class="empty">Tidak ada aktivitas yang cocok.</div><?php else: ?>
<div class="table-wrap"><table class="stack">
  <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Keterangan</th><th>IP</th></tr></thead>
  <tbody><?php foreach ($rows as $l): ?>
    <tr><td class="num"><?= date('d/m/Y H:i:s', strtotime($l['created_at'])) ?></td><td><?= esc($l['name'] ?? 'Sistem') ?></td><td><?= esc($l['activity']) ?></td><td class="hide-sm"><span class="truncate" style="display:block;max-width:44ch"><?= esc($l['description']) ?></span></td><td class="hide-sm num"><?= esc($l['ip_address']) ?></td></tr>
  <?php endforeach ?></tbody>
</table></div><?php endif ?>
<?= $this->endSection() ?>
