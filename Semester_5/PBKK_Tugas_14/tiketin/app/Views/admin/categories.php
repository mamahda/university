<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>Kategori acara<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="title-row"><div><h1>Kategori acara</h1><p class="sub">Dipakai untuk filter di halaman publik. Kategori yang masih dipakai acara tidak bisa dihapus.</p></div></div>
<div class="grid top">
  <section class="panel" style="grid-column: span 7" aria-labelledby="h-list">
    <header><h2 id="h-list"><?= count($rows) ?> kategori</h2></header>
    <table class="stack">
      <thead><tr><th>Nama</th><th class="n">Acara</th><th></th></tr></thead>
      <tbody><?php foreach ($rows as $c): ?>
        <tr><td><span class="id"><?= esc($c['category_name']) ?></span><span class="meta-line"><?= esc($c['description'] ?? '') ?></span></td><td class="n num"><?= (int) $c['events'] ?></td>
        <td class="act"><a class="btn sm" href="?edit=<?= $c['id'] ?>">Ubah</a>
          <form method="post" action="<?= site_url('admin/categories/' . $c['id'] . '/delete') ?>" onsubmit="return confirm('Hapus kategori ini?')"><?= csrf_field() ?><button class="btn sm ghost danger" <?= $c['events'] ? 'disabled title="Masih dipakai acara"' : '' ?>>Hapus</button></form></td></tr>
      <?php endforeach ?></tbody>
    </table>
  </section>
  <form class="panel" style="grid-column: span 5" method="post" action="<?= site_url('admin/categories') ?>">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
    <header><h2><?= $edit ? 'Ubah kategori' : 'Kategori baru' ?></h2></header>
    <div class="form-grid">
      <div class="field full"><label for="cn">Nama</label><input class="input" id="cn" name="category_name" required value="<?= esc(old('category_name', $edit['category_name'] ?? '')) ?>"></div>
      <div class="field full"><label for="cd">Keterangan</label><input class="input" id="cd" name="description" value="<?= esc(old('description', $edit['description'] ?? '')) ?>"></div>
    </div>
    <div class="form-actions"><button class="btn primary" type="submit">Simpan</button><?php if ($edit): ?><a class="btn ghost" href="<?= site_url('admin/categories') ?>">Batal</a><?php endif ?></div>
  </form>
</div>
<?= $this->endSection() ?>
