<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>Pengaturan<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="title-row"><div><h1>Pengaturan</h1><p class="sub">Berlaku untuk pesanan baru; pesanan yang sudah dibuat memakai nilai saat dipesan.</p></div></div>
<div class="grid top">
  <form class="panel" style="grid-column: span 7" method="post" action="<?= site_url('admin/settings') ?>">
    <?= csrf_field() ?>
    <header><h2>Penjualan</h2></header>
    <div class="form-grid">
      <div class="field"><label for="an">Nama aplikasi</label><input class="input" id="an" name="app_name" value="<?= esc(old('app_name', $s['app_name'] ?? 'TIKETIN')) ?>"></div>
      <div class="field"><label for="se">Email bantuan</label><input class="input" id="se" type="email" name="support_email" value="<?= esc(old('support_email', $s['support_email'] ?? '')) ?>"></div>
      <div class="field"><label for="af">Biaya layanan per pesanan (Rp)</label><input class="input num" id="af" type="number" min="0" step="500" name="admin_fee" value="<?= esc(old('admin_fee', $s['admin_fee'] ?? 5000)) ?>"></div>
      <div class="field"><label for="bt">Batas bayar (menit)</label><input class="input num" id="bt" type="number" min="1" max="1440" name="booking_timeout" value="<?= esc(old('booking_timeout', $s['booking_timeout'] ?? 15)) ?>" aria-describedby="bth"><span class="hint" id="bth">Tiket ditahan selama ini, lalu dilepas ke stok.</span></div>
      <div class="field full"><label style="display:flex;gap:10px;align-items:center;font-weight:400"><input class="switch" type="checkbox" name="require_approval" value="1" <?= ($s['require_approval'] ?? '0') === '1' ? 'checked' : '' ?>> Acara dari penyelenggara perlu persetujuan admin sebelum tayang</label></div>
    </div>
    <div class="form-actions"><button class="btn primary" type="submit">Simpan pengaturan</button></div>
  </form>
  <section class="panel" style="grid-column: span 5" aria-labelledby="h-ap">
    <header><h2 id="h-ap">Menunggu persetujuan</h2><a class="card-link" href="<?= site_url('admin/activity') ?>">Log aktivitas</a></header>
    <?php if (! $pendingEvents): ?><div class="empty">Tidak ada acara yang menunggu persetujuan.</div><?php endif ?>
    <div class="rows"><?php foreach ($pendingEvents as $e): ?>
      <div class="row"><span style="flex:1"><?= esc($e['event_name']) ?><span class="meta" style="display:block"><?= esc($e['organizer']) ?> · <?= esc(tgl($e['event_date'])) ?></span></span>
        <form method="post" action="<?= site_url('admin/events/' . $e['id'] . '/status') ?>"><?= csrf_field() ?><input type="hidden" name="to" value="published"><button class="btn sm primary">Setujui</button></form></div>
    <?php endforeach ?></div>
  </section>
</div>
<?= $this->endSection() ?>
