<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?><?= esc($b['booking_code']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="crumb"><a href="<?= site_url('admin/bookings') ?>">Pesanan</a><span>/</span><span class="num"><?= esc($b['booking_code']) ?></span></div>
<div class="title-row"><div><h1><?= esc($b['buyer_name']) ?></h1><p class="sub"><?= esc($b['event_name']) ?> · <?= esc(tgl($b['event_date'])) ?> · <?= status_pill($b['status']) ?></p></div></div>
<div class="grid top">
  <section class="panel" style="grid-column: span 6" aria-labelledby="h-r">
    <header><h2 id="h-r">Rincian</h2></header>
    <div class="rows money-rows">
      <?php foreach ($items as $it): ?><div class="row"><span><?= esc($it['ticket_name']) ?> × <?= (int) $it['quantity'] ?> @ <?= rupiah($it['unit_price']) ?></span><span class="num"><?= rupiah($it['subtotal']) ?></span></div><?php endforeach ?>
      <div class="row"><span>Biaya layanan</span><span class="num"><?= rupiah($b['admin_fee']) ?></span></div>
      <div class="row total"><span>Total</span><span class="num"><?= rupiah($b['total_amount']) ?></span></div>
    </div>
  </section>
  <section class="panel" style="grid-column: span 6" aria-labelledby="h-p">
    <header><h2 id="h-p">Pemesan</h2></header>
    <dl class="dl">
      <dt>Email</dt><dd><?= esc($b['buyer_email']) ?></dd><dt>Nomor HP</dt><dd class="num"><?= esc($b['buyer_phone']) ?></dd>
      <dt>Akun</dt><dd><?= esc($b['account']) ?></dd><dt>Dipesan</dt><dd><?= esc(tgl($b['booking_date'], true)) ?></dd>
      <dt>Batas bayar</dt><dd><?= esc(tgl($b['expired_at'], true)) ?></dd>
    </dl>
  </section>
  <section class="panel" style="grid-column: span 6" aria-labelledby="h-pay">
    <header><h2 id="h-pay">Percobaan bayar</h2></header>
    <?php if (! $payments): ?><div class="empty">Pemesan belum memilih cara bayar.</div><?php else: ?>
    <table><thead><tr><th>Referensi</th><th>Metode</th><th>Status</th><th></th></tr></thead><tbody>
      <?php foreach ($payments as $p): ?><tr><td class="num"><?= esc($p['payment_reference']) ?><span class="meta-line"><?= esc(tgl($p['created_at'], true)) ?></span></td><td><?= esc($methods[$p['payment_method']] ?? $p['payment_method']) ?></td><td><?= status_pill($p['payment_status']) ?></td>
      <td class="act"><?php if ($p['payment_status'] === 'Pending' && me('role') === 'admin'): ?><form method="post" action="<?= site_url('admin/payments/' . $p['id'] . '/confirm') ?>" onsubmit="return confirm('Tandai lunas secara manual? Tiket akan terbit.')"><?= csrf_field() ?><button class="btn sm">Konfirmasi</button></form><?php endif ?></td></tr><?php endforeach ?>
    </tbody></table><?php endif ?>
  </section>
  <section class="panel" style="grid-column: span 6" aria-labelledby="h-t">
    <header><h2 id="h-t">E-ticket</h2></header>
    <?php if (! $tickets): ?><div class="empty">Tiket terbit setelah pembayaran lunas.</div><?php else: ?>
    <table><thead><tr><th>Peserta</th><th>Kode</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($tickets as $t): ?><tr><td><?= esc($t['attendee_name']) ?><span class="meta-line"><?= esc($t['ticket_name']) ?></span></td><td class="num"><?= esc($t['ticket_code']) ?></td><td><?= status_pill($t['status']) ?></td></tr><?php endforeach ?>
    </tbody></table><?php endif ?>
  </section>
</div>
<?= $this->endSection() ?>
