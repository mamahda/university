<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>Acara<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="title-row"><div><h1>Acara</h1><p class="sub"><?= me('role') === 'organizer' ? 'Acara yang Anda selenggarakan.' : 'Semua acara dari semua penyelenggara.' ?></p></div><div class="actions"><a class="btn primary" href="<?= site_url('admin/events/new') ?>">Buat acara</a></div></div>
<nav class="tabs" aria-label="Status acara">
  <a href="<?= site_url('admin/events') ?>" aria-selected="<?= $status ? 'false' : 'true' ?>">Semua <span class="meta num"><?= array_sum($counts) ?></span></a>
  <?php foreach (['published' => 'Tayang', 'pending' => 'Menunggu persetujuan', 'draft' => 'Draf', 'archived' => 'Arsip'] as $k => $v): if ($k === 'pending' && empty($counts['pending'])) continue; ?>
    <a href="<?= site_url('admin/events?status=' . $k) ?>" aria-selected="<?= $status === $k ? 'true' : 'false' ?>"><?= $v ?> <span class="meta num"><?= (int) ($counts[$k] ?? 0) ?></span></a>
  <?php endforeach ?>
</nav>
<form class="toolbar" method="get"><?php if ($status): ?><input type="hidden" name="status" value="<?= esc($status) ?>"><?php endif ?>
  <label class="sr" for="eq">Cari acara</label><input class="input search-input" id="eq" type="search" name="q" value="<?= esc($q) ?>" placeholder="Cari nama acara atau tempat"><button class="btn">Cari</button><span class="spacer"></span><span class="count num"><?= count($rows) ?> acara</span></form>
<?php if (! $rows): ?><div class="empty">Belum ada acara di sini. <a class="card-link" href="<?= site_url('admin/events/new') ?>">Buat acara</a></div><?php else: ?>
<div class="table-wrap"><table class="stack">
  <thead><tr><th>Acara</th><th>Tanggal</th><th class="n">Terjual</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $e): ?>
    <tr>
      <td><img class="thumb" src="<?= poster_url($e['poster']) ?>" alt="" width="40" height="50" loading="lazy"><span class="id"><?= esc($e['event_name']) ?></span><span class="meta-line"><?= esc($e['venue']) ?> · <?= esc($e['category_name']) ?><?= me('role') === 'admin' ? ' · ' . esc($e['organizer']) : '' ?></span></td>
      <td><?= esc(tgl($e['event_date'])) ?><span class="meta-line num"><?= jam($e['start_time']) ?> WIB</span></td>
      <td class="n num"><?= (int) $e['sold'] ?> <span class="meta">/ <?= (int) $e['quota'] ?></span></td>
      <td><?= status_pill($e['status']) ?></td>
      <td class="act">
        <a class="btn sm" href="<?= site_url('admin/events/' . $e['id'] . '/tickets') ?>">Tiket</a>
        <a class="btn sm" href="<?= site_url('admin/events/' . $e['id'] . '/edit') ?>">Ubah</a>
        <?php if ($e['status'] === 'pending' && me('role') === 'admin'): ?>
          <form method="post" action="<?= site_url('admin/events/' . $e['id'] . '/status') ?>"><?= csrf_field() ?><input type="hidden" name="to" value="published"><button class="btn sm primary">Setujui</button></form>
        <?php endif ?>
        <form method="post" action="<?= site_url('admin/events/' . $e['id'] . '/delete') ?>" onsubmit="return confirm('Hapus acara ini? Acara yang sudah punya pesanan akan diarsipkan.')"><?= csrf_field() ?><button class="btn sm ghost danger">Hapus</button></form>
      </td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table></div>
<?php endif ?>
<?= $this->endSection() ?>
