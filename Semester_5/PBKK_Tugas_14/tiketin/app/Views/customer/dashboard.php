<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>Beranda<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $next = $upcoming[0] ?? null; ?>
<div class="title-row">
  <div>
    <h1>Halo, <?= esc(explode(' ', me('name'))[0]) ?></h1>
    <p class="sub finding">
      <?php if ($pending): ?><b><?= count($pending) ?> pesanan menunggu pembayaran.</b> Tiketnya ditahan sampai batas waktu, setelah itu kembali ke stok.
      <?php elseif ($next): ?>Acara berikutnya: <b><?= esc($next['event_name']) ?></b>, <?= esc(tgl($next['event_date'])) ?>.
      <?php else: ?>Belum ada tiket untuk acara mendatang.<?php endif ?>
    </p>
  </div>
  <div class="actions"><a class="btn primary" href="<?= site_url('events') ?>">Cari acara</a></div>
</div>

<div class="grid top">
  <section class="panel" style="grid-column: span 7" aria-labelledby="h-pay">
    <header><h2 id="h-pay"><?= $pending ? 'Selesaikan pembayaran' : 'Tiket untuk acara mendatang' ?></h2>
      <?php if (! $pending): ?><a class="card-link" href="<?= site_url('my/tickets') ?>">Semua tiket</a><?php endif ?></header>
    <?php if ($pending): ?>
      <div class="rows">
        <?php foreach ($pending as $p): ?>
          <div class="row">
            <div style="flex:1;min-width:0"><b><?= esc($p['event_name']) ?></b><span class="meta" style="display:block"><?= esc($p['booking_code']) ?> · <?= rupiah($p['total_amount']) ?></span></div>
            <div style="text-align:right"><span class="deadline" data-deadline="<?= strtotime($p['expired_at']) * 1000 ?>" style="font-size:20px">--:--</span><span class="meta" style="display:block">sisa waktu bayar</span></div>
            <a class="btn primary" href="<?= site_url('my/bookings/' . $p['booking_code']) ?>">Bayar</a>
          </div>
        <?php endforeach ?>
      </div>
    <?php elseif ($upcoming): ?>
      <div class="rows">
        <?php foreach (array_slice($upcoming, 0, 4) as $t): ?>
          <div class="row">
            <img class="thumb" src="<?= poster_url($t['poster']) ?>" alt="" width="40" height="50" style="margin:0">
            <div style="flex:1;min-width:0"><b><?= esc($t['event_name']) ?></b><span class="meta" style="display:block"><?= esc(tgl($t['event_date'])) ?>, <?= jam($t['start_time']) ?> · <?= esc($t['ticket_name']) ?> · <?= esc($t['attendee_name']) ?></span></div>
            <a class="btn" href="<?= site_url('my/tickets') ?>#<?= $t['ticket_code'] ?>">Lihat QR</a>
          </div>
        <?php endforeach ?>
      </div>
    <?php else: ?>
      <div class="empty">Tiket yang sudah dibayar muncul di sini, lengkap dengan QR untuk masuk.</div>
    <?php endif ?>
  </section>

  <section class="panel" style="grid-column: span 5" aria-labelledby="h-sum">
    <header><h2 id="h-sum">Ringkasan akun</h2></header>
    <div class="dl">
      <dt>Pesanan lunas</dt><dd class="num"><?= (int) $counts['paid'] ?> dari <?= (int) $counts['total'] ?> pesanan</dd>
      <dt>Tiket belum dipakai</dt><dd class="num"><?= count($upcoming) ?> tiket</dd>
      <dt>Total belanja</dt><dd class="num"><?= rupiah($counts['spent']) ?></dd>
    </div>
  </section>

  <section class="panel" style="grid-column: 1 / -1" aria-labelledby="h-recent">
    <header><h2 id="h-recent">Pesanan terakhir</h2><a class="card-link" href="<?= site_url('my/bookings') ?>">Semua pesanan</a></header>
    <?php if (! $recent): ?><div class="empty">Belum ada pesanan. Pilih acara dari jadwal untuk mulai.</div><?php else: ?>
    <div class="table-wrap"><table class="stack">
      <thead><tr><th>Acara</th><th>Kode</th><th>Tanggal pesan</th><th class="n">Total</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($recent as $r): ?>
          <tr>
            <td><a class="id" href="<?= site_url('my/bookings/' . $r['booking_code']) ?>"><?= esc($r['event_name']) ?></a><span class="meta-line"><?= esc(tgl($r['event_date'])) ?></span></td>
            <td class="hide-sm num"><?= esc($r['booking_code']) ?></td>
            <td class="hide-sm"><?= esc(tgl($r['booking_date'], true)) ?></td>
            <td class="n num"><?= rupiah($r['total_amount']) ?></td>
            <td><?= status_pill($r['status']) ?></td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table></div>
    <?php endif ?>
  </section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><?= view('partials/countdown') ?><?= $this->endSection() ?>
