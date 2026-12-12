<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>Pengguna<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $roleName = ['admin' => 'Super admin', 'organizer' => 'Penyelenggara', 'officer' => 'Petugas pintu', 'customer' => 'Pembeli']; ?>
<div class="title-row"><div><h1>Pengguna</h1><p class="sub"><?= array_sum($counts) ?> akun terdaftar.</p></div><div class="actions"><a class="btn primary" href="<?= site_url('admin/users/new') ?>">Tambah akun</a></div></div>
<nav class="tabs" aria-label="Peran">
  <a href="<?= site_url('admin/users') ?>" aria-selected="<?= $role ? 'false' : 'true' ?>">Semua</a>
  <?php foreach ($roleName as $k => $v): ?><a href="<?= site_url('admin/users?role=' . $k) ?>" aria-selected="<?= $role === $k ? 'true' : 'false' ?>"><?= $v ?> <span class="num meta"><?= (int) ($counts[$k] ?? 0) ?></span></a><?php endforeach ?>
</nav>
<form class="toolbar" method="get"><?php if ($role): ?><input type="hidden" name="role" value="<?= esc($role) ?>"><?php endif ?>
  <label class="sr" for="uq">Cari</label><input class="input search-input" id="uq" type="search" name="q" value="<?= esc($q) ?>" placeholder="Cari nama atau email"><button class="btn">Cari</button><span class="spacer"></span><span class="count num"><?= count($rows) ?> akun</span></form>
<?php if (! $rows): ?><div class="empty">Tidak ada akun yang cocok.</div><?php else: ?>
<div class="table-wrap"><table class="stack">
  <thead><tr><th>Nama</th><th>Peran</th><th>Nomor HP</th><th>Terdaftar</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $u): ?>
    <tr>
      <td><span class="id"><?= esc($u['name']) ?></span><span class="meta-line"><?= esc($u['email']) ?></span></td>
      <td><?= $roleName[$u['role_name']] ?? esc($u['role_name']) ?></td>
      <td class="hide-sm num"><?= esc($u['phone'] ?? '—') ?></td>
      <td class="hide-sm"><?= esc(tgl($u['created_at'])) ?></td>
      <td><?= status_pill($u['status']) ?></td>
      <td class="act">
        <a class="btn sm" href="<?= site_url('admin/users/' . $u['id'] . '/edit') ?>">Ubah</a>
        <?php if ((int) $u['id'] !== (int) me('id')): ?>
          <form method="post" action="<?= site_url('admin/users/' . $u['id'] . '/toggle') ?>"><?= csrf_field() ?><button class="btn sm" type="submit"><?= $u['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
          <form method="post" action="<?= site_url('admin/users/' . $u['id'] . '/delete') ?>" onsubmit="return confirm('Hapus akun <?= esc($u['name'], 'js') ?>? Riwayat transaksinya tetap tersimpan.')"><?= csrf_field() ?><button class="btn sm ghost danger" type="submit">Hapus</button></form>
        <?php endif ?>
      </td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table></div>
<?php endif ?>
<?= $this->endSection() ?>
