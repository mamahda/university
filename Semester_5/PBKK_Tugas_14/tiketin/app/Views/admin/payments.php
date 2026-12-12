<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>Pembayaran<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="title-row"><div><h1>Pembayaran</h1><p class="sub">Setiap percobaan bayar dan callback gateway yang masuk.</p></div></div>
<nav class="tabs" aria-label="Status">
  <?php foreach (['' => 'Semua', 'Pending' => 'Menunggu', 'Paid' => 'Lunas', 'Failed' => 'Gagal', 'Expired' => 'Kedaluwarsa'] as $k => $v): ?>
    <a href="<?= site_url('admin/payments' . ($k ? '?status=' . $k : '')) ?>" aria-selected="<?= ($status ?? '') === $k ? 'true' : 'false' ?>"><?= $v ?></a>
  <?php endforeach ?>
</nav>
<div class="grid top">
  <section style="grid-column: span 8" aria-label="Daftar pembayaran">
    <?php if (! $rows): ?><div class="empty">Tidak ada pembayaran dengan status ini.</div><?php else: ?>
    <div class="table-wrap"><table class="stack">
      <thead><tr><th>Referensi</th><th>Metode</th><th class="n">Nominal</th><th>Status</th><th></th></tr></thead>
      <tbody><?php foreach ($rows as $p): ?>
        <tr>
          <td><span class="id num"><?= esc($p['payment_reference']) ?></span><span class="meta-line"><a href="<?= site_url('admin/bookings/' . $p['booking_code']) ?>"><?= esc($p['buyer_name']) ?></a> · <?= esc($p['event_name']) ?></span></td>
          <td class="hide-sm"><?= esc($methods[$p['payment_method']] ?? $p['payment_method']) ?><span class="meta-line"><?= $p['paid_at'] ? 'Lunas ' . date('d/m H:i', strtotime($p['paid_at'])) : 'Dibuat ' . date('d/m H:i', strtotime($p['created_at'])) ?></span></td>
          <td class="n num"><?= rupiah($p['amount']) ?></td>
          <td><?= status_pill($p['payment_status']) ?></td>
          <td class="act"><?php if ($p['payment_status'] === 'Pending' && me('role') === 'admin'): ?><form method="post" action="<?= site_url('admin/payments/' . $p['id'] . '/confirm') ?>" onsubmit="return confirm('Tandai lunas secara manual?')"><?= csrf_field() ?><button class="btn sm">Konfirmasi</button></form><?php endif ?></td>
        </tr>
      <?php endforeach ?></tbody>
    </table></div><?php endif ?>
  </section>
  <section class="panel" style="grid-column: span 4" aria-labelledby="h-log">
    <header><h2 id="h-log">Callback gateway terakhir</h2></header>
    <?php if (! $logs): ?><div class="empty">Belum ada callback.</div><?php endif ?>
    <div class="rows"><?php foreach ($logs as $l): ?>
      <div class="row" style="display:block"><span class="num" style="display:block"><?= esc($l['gateway_event_id']) ?></span>
        <span class="meta"><?= date('d/m H:i:s', strtotime($l['processed_at'])) ?> · <?= $l['signature_valid'] ? 'signature valid' : '<b style="color:var(--negative)">signature salah</b>' ?> · <?= esc($l['result']) ?></span></div>
    <?php endforeach ?></div>
  </section>
</div>
<?= $this->endSection() ?>
