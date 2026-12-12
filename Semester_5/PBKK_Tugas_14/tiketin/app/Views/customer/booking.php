<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?><?= esc($b['booking_code']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $isPending = $b['status'] === 'Pending'; ?>
<div class="crumb"><a href="<?= site_url('my/bookings') ?>">Pesanan</a><span>/</span><span class="num"><?= esc($b['booking_code']) ?></span></div>
<div class="title-row">
  <div>
    <h1><?= esc($b['event_name']) ?></h1>
    <p class="sub"><?= esc(tgl($b['event_date'])) ?>, <?= jam($b['start_time']) ?> WIB · <?= esc($b['venue']) ?> · <?= status_pill($b['status']) ?></p>
  </div>
  <div class="actions">
    <?php if ($b['status'] === 'Paid'): ?>
      <a class="btn" href="<?= site_url('my/bookings/' . $b['booking_code'] . '/receipt') ?>">Bukti transaksi</a>
    <?php endif ?>
    <?php if ($isPending): ?>
      <form method="post" action="<?= site_url('my/bookings/' . $b['booking_code'] . '/cancel') ?>" onsubmit="return confirm('Batalkan pesanan ini? Tiketnya akan dilepas ke stok.')"><?= csrf_field() ?><button class="btn danger" type="submit">Batalkan pesanan</button></form>
    <?php endif ?>
  </div>
</div>

<div class="grid top">
  <?php if ($isPending): ?>
  <section class="panel" style="grid-column: span 7" aria-labelledby="h-pay">
    <header><h2 id="h-pay">Pilih cara bayar</h2><span class="meta">Batas bayar <?= date('H:i', strtotime($b['expired_at'])) ?> WIB</span></header>
    <p class="deadline" data-deadline="<?= strtotime($b['expired_at']) * 1000 ?>">--:--</p>
    <p class="meta" style="margin-bottom:16px">Sisa waktu sebelum tiket dilepas kembali ke stok.</p>
    <form method="post" action="<?= site_url('my/bookings/' . $b['booking_code'] . '/pay') ?>">
      <?= csrf_field() ?>
      <fieldset style="border:0;padding:0;margin:0"><legend class="sr">Metode pembayaran</legend>
      <div class="methods">
        <?php $i = 0; foreach ($methods as $k => $v): ?>
          <label><input type="radio" name="method" value="<?= $k ?>" <?= $i++ === 0 ? 'checked' : '' ?>><span><?= esc($v) ?></span></label>
        <?php endforeach ?>
      </div></fieldset>
      <button class="btn primary" type="submit" style="margin-top:16px;height:40px">Bayar <?= rupiah($b['total_amount']) ?></button>
    </form>
    <?php if ($payment && $payment['payment_status'] === 'Pending'): ?>
      <p style="margin-top:12px">Sudah membuat kode bayar? <a class="card-link" href="<?= site_url('my/payments/' . $payment['payment_reference']) ?>">Buka instruksi <?= esc($methods[$payment['payment_method']] ?? '') ?></a></p>
    <?php endif ?>
  </section>
  <?php endif ?>

  <section class="panel" style="grid-column: span <?= $isPending ? 5 : 6 ?>" aria-labelledby="h-sum">
    <header><h2 id="h-sum">Rincian</h2><span class="meta num"><?= esc($b['booking_code']) ?></span></header>
    <div class="rows money-rows">
      <?php foreach ($items as $it): ?>
        <div class="row"><span><?= esc($it['ticket_name']) ?> × <?= (int) $it['quantity'] ?><span class="meta" style="display:block"><?= esc(implode(', ', json_decode($it['attendees'] ?? '[]', true) ?: [])) ?></span></span><span class="num"><?= rupiah($it['subtotal']) ?></span></div>
      <?php endforeach ?>
      <div class="row"><span>Biaya layanan</span><span class="num"><?= rupiah($b['admin_fee']) ?></span></div>
      <?php if ((float) $b['discount'] > 0): ?><div class="row"><span>Diskon</span><span class="num">−<?= rupiah($b['discount']) ?></span></div><?php endif ?>
      <div class="row total"><span>Total</span><span class="num"><?= rupiah($b['total_amount']) ?></span></div>
    </div>
  </section>
  <?php if (! $isPending): ?>
  <section class="panel" style="grid-column: span 6" aria-labelledby="h-buyer">
    <header><h2 id="h-buyer">Pemesan</h2></header>
    <dl class="dl">
      <dt>Nama</dt><dd><?= esc($b['buyer_name']) ?></dd>
      <dt>Email</dt><dd><?= esc($b['buyer_email']) ?></dd>
      <dt>Nomor HP</dt><dd class="num"><?= esc($b['buyer_phone']) ?></dd>
      <dt>Dipesan</dt><dd><?= esc(tgl($b['booking_date'], true)) ?></dd>
      <?php if ($payment): ?><dt>Pembayaran</dt><dd><?= esc($methods[$payment['payment_method']] ?? $payment['payment_method']) ?> · <?= status_pill($payment['payment_status']) ?></dd><?php endif ?>
    </dl>
  </section>
  <?php endif ?>

  <?php if ($tickets): ?>
  <section class="panel" style="grid-column: 1 / -1" aria-labelledby="h-tix">
    <header><h2 id="h-tix">E-ticket (<?= count($tickets) ?>)</h2><span class="meta">Tunjukkan QR di pintu masuk. Satu QR untuk satu orang.</span></header>
    <div class="ticket-list"><?php foreach ($tickets as $t): ?><?= view('partials/ticket', ['t' => $t]) ?><?php endforeach ?></div>
  </section>
  <?php endif ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><?= view('partials/countdown') ?><?= $this->endSection() ?>
