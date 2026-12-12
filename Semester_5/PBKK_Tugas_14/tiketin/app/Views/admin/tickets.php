<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>Tiket <?= esc($e['event_name']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $errs = session('errors') ?? []; $v = static fn ($f, $d = '') => esc(old($f, $edit[$f] ?? $d)); $dt = static fn ($f) => esc(old($f, isset($edit[$f]) && $edit[$f] ? date('Y-m-d\TH:i', strtotime($edit[$f])) : '')); ?>
<div class="crumb"><a href="<?= site_url('admin/events') ?>">Acara</a><span>/</span><a href="<?= site_url('admin/events/' . $e['id'] . '/edit') ?>"><?= esc($e['event_name']) ?></a><span>/</span><span>Tiket</span></div>
<div class="title-row"><div><h1>Kategori tiket</h1><p class="sub"><?= esc(tgl($e['event_date'])) ?> · <?= esc($e['venue']) ?> · <?= status_pill($e['status']) ?></p></div></div>
<div class="grid top">
  <section class="panel" style="grid-column: span 7" aria-labelledby="h-l">
    <header><h2 id="h-l"><?= count($rows) ?> kategori</h2><span class="legend"><span><i style="background:var(--chart-1)"></i>Terjual</span><span><i style="background:var(--chart-2)"></i>Ditahan</span></span></header>
    <?php if (! $rows): ?><div class="empty">Belum ada kategori tiket. Isi formulir di samping untuk membuka penjualan.</div><?php endif ?>
    <div class="rows">
      <?php foreach ($rows as $t): $q = max(1, (int) $t['quota']); $left = stock_left($t); ?>
        <div class="row" style="display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px 16px">
          <div><b><?= esc($t['ticket_name']) ?></b> <?= $t['status'] !== 'active' ? status_pill('inactive') : '' ?>
            <span class="meta" style="display:block"><?= rupiah($t['price']) ?> · maks. <?= (int) $t['max_per_order'] ?>/pesanan · jual <?= $t['sale_start'] ? date('d/m H:i', strtotime($t['sale_start'])) : 'sekarang' ?> – <?= $t['sale_end'] ? date('d/m H:i', strtotime($t['sale_end'])) : 'hari-H' ?></span></div>
          <div class="act" style="white-space:nowrap"><a class="btn sm" href="?edit=<?= $t['id'] ?>">Ubah</a>
            <form class="inline" method="post" action="<?= site_url('admin/events/' . $e['id'] . '/tickets/' . $t['id'] . '/delete') ?>" onsubmit="return confirm('Hapus kategori ini? Jika sudah laku, kategori hanya dinonaktifkan.')"><?= csrf_field() ?><button class="btn sm ghost danger">Hapus</button></form></div>
          <div class="qrow" style="grid-column:1/-1;grid-template-columns:minmax(0,1fr) 120px">
            <span class="qbar" role="img" aria-label="<?= (int) $t['sold_qty'] ?> terjual, <?= (int) $t['reserved_qty'] ?> ditahan dari <?= (int) $t['quota'] ?>"><span class="sold" style="width:<?= round($t['sold_qty'] / $q * 100, 2) ?>%"></span><span class="held" style="width:<?= round($t['reserved_qty'] / $q * 100, 2) ?>%"></span></span>
            <span class="left num<?= $left / $q < 0.15 ? ' low' : '' ?>">sisa <?= $left ?> / <?= (int) $t['quota'] ?></span>
          </div>
        </div>
      <?php endforeach ?>
    </div>
  </section>
  <form class="panel" style="grid-column: span 5" method="post" action="<?= site_url('admin/events/' . $e['id'] . '/tickets') ?>">
    <?= csrf_field() ?><input type="hidden" name="tid" value="<?= $edit['id'] ?? '' ?>">
    <header><h2><?= $edit ? 'Ubah ' . esc($edit['ticket_name']) : 'Kategori baru' ?></h2><?php if ($edit): ?><a class="card-link" href="<?= site_url('admin/events/' . $e['id'] . '/tickets') ?>">Batal</a><?php endif ?></header>
    <div class="form-grid">
      <div class="field full"><label for="tn">Nama</label><input class="input" id="tn" name="ticket_name" required value="<?= $v('ticket_name') ?>" placeholder="Reguler, VIP, Mahasiswa"></div>
      <div class="field"><label for="tp">Harga (Rp)</label><input class="input num" id="tp" type="number" min="0" step="1000" name="price" required value="<?= esc((int) old('price', $edit['price'] ?? '')) ?: '' ?>"></div>
      <div class="field"><label for="tq">Kuota</label><input class="input num" id="tq" type="number" min="1" name="quota" required value="<?= $v('quota') ?>" aria-describedby="tqh"><?php if ($edit): ?><span class="hint" id="tqh">Minimal <?= $edit['sold_qty'] + $edit['reserved_qty'] ?> (terjual + ditahan).</span><?php endif ?></div>
      <div class="field"><label for="tm">Maks. per pesanan</label><input class="input num" id="tm" type="number" min="1" max="20" name="max_per_order" required value="<?= $v('max_per_order', 5) ?>"></div>
      <div class="field"><label for="tst">Status</label><select class="input" id="tst" name="status"><option value="active" <?= old('status', $edit['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Aktif</option><option value="inactive" <?= old('status', $edit['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option></select></div>
      <div class="field"><label for="ts">Mulai jual</label><input class="input" id="ts" type="datetime-local" name="sale_start" value="<?= $dt('sale_start') ?>"></div>
      <div class="field"><label for="te">Akhir jual</label><input class="input" id="te" type="datetime-local" name="sale_end" value="<?= $dt('sale_end') ?>"></div>
    </div>
    <div class="form-actions"><button class="btn primary" type="submit">Simpan kategori</button></div>
  </form>
</div>
<?= $this->endSection() ?>
