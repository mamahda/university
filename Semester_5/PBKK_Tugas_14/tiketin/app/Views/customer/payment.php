<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>Pembayaran<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="crumb"><a href="<?= site_url('my/bookings/' . $p['booking_code']) ?>" class="num"><?= esc($p['booking_code']) ?></a><span>/</span><span>Pembayaran</span></div>
<div class="title-row"><div><h1><?= esc($methods[$p['payment_method']]) ?></h1><p class="sub"><?= esc($p['event_name']) ?> · referensi <span class="num"><?= esc($p['payment_reference']) ?></span></p></div></div>
<div class="grid top">
  <section class="panel" style="grid-column: span 7" aria-labelledby="h-code">
    <header><h2 id="h-code"><?= $p['payment_method'] === 'qris' ? 'Kode QRIS' : ($p['payment_method'] === 'ewallet' ? 'Kode pembayaran e-wallet' : 'Nomor virtual account') ?></h2></header>
    <?php if ($p['payment_method'] === 'qris'): ?>
      <img src="<?= qr_svg($p['payment_reference'] . '|' . $p['amount']) ?>" alt="QRIS untuk <?= rupiah($p['amount']) ?>" width="200" height="200">
    <?php endif ?>
    <p class="paycode"><?= esc(trim(chunk_split($p['payment_code'], 4, ' '))) ?></p>
    <dl class="dl" style="margin-top:16px">
      <dt>Jumlah tepat</dt><dd class="num"><b><?= rupiah($p['amount']) ?></b></dd>
      <dt>Bayar sebelum</dt><dd><span class="num"><?= date('H:i', strtotime($p['expired_at'])) ?> WIB</span> · sisa <span class="num" data-deadline="<?= strtotime($p['expired_at']) * 1000 ?>">--:--</span></dd>
    </dl>
  </section>
  <section class="panel" style="grid-column: span 5" aria-labelledby="h-sbx">
    <header><h2 id="h-sbx">Gateway sandbox</h2></header>
    <p style="margin-bottom:16px">Aplikasi ini memakai gateway uji. Tombol di bawah mengirim callback bertanda tangan HMAC ke sistem, sama seperti gateway sungguhan setelah Anda membayar.</p>
    <form method="post" action="<?= site_url('my/payments/' . $p['payment_reference'] . '/simulate') ?>"><?= csrf_field() ?><button class="btn primary" type="submit" style="height:40px">Saya sudah bayar <?= rupiah($p['amount']) ?></button></form>
    <p class="meta" style="margin-top:12px">Ganti metode? <a class="card-link" href="<?= site_url('my/bookings/' . $p['booking_code']) ?>">Kembali ke pesanan</a></p>
  </section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><?= view('partials/countdown') ?><?= $this->endSection() ?>
