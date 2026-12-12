<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>Beranda<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$sum = static fn ($k) => array_sum($series[$k]);
$today = end($series['revenue']);
?>
<div class="title-row">
  <div>
    <h1>Penjualan 14 hari terakhir</h1>
    <p class="sub finding">
      <?php if ($finding && $finding['ratio'] < 0.35): $q = $finding['q']; ?>
        <b><?= esc($q['event_name']) ?></b>: kategori <?= esc($q['ticket_name']) ?> <span class="<?= $finding['left'] <= 5 ? 'neg' : '' ?>"><?= $finding['left'] > 0 ? 'tinggal ' . (int) $finding['left'] . ' dari ' . (int) $q['quota'] . ' tiket' : 'habis terjual (' . (int) $q['quota'] . ' tiket)' ?></span>.
      <?php else: ?>Semua kategori tiket masih di atas 35% kuota.<?php endif ?>
    </p>
  </div>
  <div class="actions">
    <a class="btn" href="<?= site_url('admin/reports') ?>">Laporan</a>
    <a class="btn primary" href="<?= site_url('admin/events/new') ?>">Buat acara</a>
  </div>
</div>

<div class="kpis" style="margin-bottom:var(--gap)">
  <div class="kpi"><div class="kpi-label">Menunggu pembayaran</div><div class="kpi-value num"><?= (int) $pending['n'] ?> <small>pesanan</small></div><div class="delta"><?= (int) $pending['n'] ? rupiah($pending['amount']) . ' tertahan' : '—' ?></div></div>
  <div class="kpi"><div class="kpi-label">Check-in hari ini</div><div class="kpi-value num"><?= $checkins ?> <small>orang</small></div><div class="delta"><a class="card-link" href="<?= site_url('admin/checkin') ?>">Buka pemindai</a></div></div>
  <div class="kpi"><div class="kpi-label">Acara mendatang yang tayang</div><div class="kpi-value num"><?= count($byEvent) ?> <small>acara</small></div><div class="delta"><a class="card-link" href="<?= site_url('admin/events?status=published') ?>">Lihat acara</a></div></div>
</div>

<section class="panel" style="margin-bottom:var(--gap)" aria-labelledby="h-sales">
  <h2 class="sr" id="h-sales">Grafik penjualan</h2>
  <div class="kpis" role="tablist" aria-label="Seri grafik" style="border:0;border-bottom:1px solid var(--border);border-radius:0;margin:-20px -20px 16px">
    <div class="kpi" role="tab" tabindex="0" aria-selected="true" data-series="revenue"><div class="kpi-label">Pendapatan</div><div class="kpi-value num"><?= rupiah($sum('revenue')) ?></div></div>
    <div class="kpi" role="tab" tabindex="-1" aria-selected="false" data-series="tickets"><div class="kpi-label">Tiket terjual</div><div class="kpi-value num"><?= number_format($sum('tickets'), 0, ',', '.') ?> <small>tiket</small></div></div>
    <div class="kpi" role="tab" tabindex="-1" aria-selected="false" data-series="orders"><div class="kpi-label">Pesanan lunas</div><div class="kpi-value num"><?= number_format($sum('orders'), 0, ',', '.') ?> <small>pesanan</small></div></div>
  </div>
  <div class="chart-head"><h3 id="chart-title">Pendapatan per hari</h3><span class="meta"><?= esc($series['labels'][0]) ?> – <?= esc(end($series['labels'])) ?> · hari ini disorot</span></div>
  <div class="chart" id="chart" role="tabpanel"></div>
</section>

<div class="grid top">
  <section class="panel" style="grid-column: span 7" aria-labelledby="h-quota">
    <header><h2 id="h-quota">Kuota tiket acara mendatang</h2>
      <span class="legend"><span><i style="background:var(--chart-1)"></i>Terjual</span><span><i style="background:var(--chart-2)"></i>Ditahan</span><span><i style="background:var(--raised);outline:1px solid var(--border)"></i>Sisa</span></span></header>
    <?php if (! $byEvent): ?><div class="empty">Belum ada acara tayang yang akan datang.</div><?php endif ?>
    <div class="quota">
      <?php foreach (array_slice($byEvent, 0, 5, true) as $id => $ev): ?>
        <div>
          <h3><a href="<?= site_url("admin/events/{$id}/tickets") ?>"><?= esc($ev['name']) ?></a><span><?= esc(tgl($ev['date'])) ?></span></h3>
          <?php foreach ($ev['tickets'] as $t): $q = max(1, (int) $t['quota']); $left = (int) $t['quota'] - $t['sold_qty'] - $t['reserved_qty']; ?>
            <div class="qrow">
              <span class="lbl"><?= esc($t['ticket_name']) ?></span>
              <span class="qbar" role="img" aria-label="<?= (int) $t['sold_qty'] ?> terjual, <?= (int) $t['reserved_qty'] ?> ditahan, <?= $left ?> sisa dari <?= (int) $t['quota'] ?>">
                <span class="sold" style="width:<?= round($t['sold_qty'] / $q * 100, 2) ?>%"></span><span class="held" style="width:<?= round($t['reserved_qty'] / $q * 100, 2) ?>%"></span>
              </span>
              <span class="left num<?= $left / $q < 0.15 ? ' low' : '' ?>"><?= $left ?> <small class="meta">/ <?= (int) $t['quota'] ?></small></span>
            </div>
          <?php endforeach ?>
        </div>
      <?php endforeach ?>
    </div>
  </section>

  <section class="panel" style="grid-column: span 5" aria-labelledby="h-recent">
    <header><h2 id="h-recent">Pesanan terbaru</h2><a class="card-link" href="<?= site_url('admin/bookings') ?>">Semua pesanan</a></header>
    <?php if (! $recent): ?><div class="empty">Belum ada pesanan.</div><?php else: ?>
    <div class="rows">
      <?php foreach ($recent as $r): ?>
        <a class="row" href="<?= site_url('admin/bookings/' . $r['booking_code']) ?>">
          <span style="flex:1;min-width:0"><span class="truncate" style="display:block"><?= esc($r['buyer_name']) ?></span><span class="meta truncate" style="display:block"><?= esc($r['event_name']) ?> · <?= date('d/m H:i', strtotime($r['booking_date'])) ?></span></span>
          <span style="text-align:right"><span class="num" style="display:block"><?= rupiah($r['total_amount']) ?></span><?= status_pill($r['status']) ?></span>
        </a>
      <?php endforeach ?>
    </div>
    <?php endif ?>
  </section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/charts.js') ?>"></script>
<script>
(() => {
  const data = <?= json_encode($series) ?>;
  const names = { revenue: 'Pendapatan per hari', tickets: 'Tiket terjual per hari', orders: 'Pesanan lunas per hari' };
  const rupiah = (v) => 'Rp' + new Intl.NumberFormat('id-ID').format(v);
  const compactRp = (v) => 'Rp' + new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 }).format(v);
  const el = document.getElementById('chart');
  const draw = (key) => {
    el.innerHTML = '';
    document.getElementById('chart-title').textContent = names[key];
    Charts.bars(el, { labels: data.labels, values: data[key], highlight: data.labels.length - 1, height: 220,
      format: key === 'revenue' ? rupiah : Charts.fmt.int, tickFormat: key === 'revenue' ? compactRp : Charts.fmt.int });
  };
  const tabs = [...document.querySelectorAll('[data-series]')];
  const pick = (t) => { tabs.forEach((x) => { x.setAttribute('aria-selected', String(x === t)); x.tabIndex = x === t ? 0 : -1; }); draw(t.dataset.series); };
  tabs.forEach((t, i) => {
    t.addEventListener('click', () => pick(t));
    t.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pick(t); }
      if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { const n = tabs[(i + (e.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length]; n.focus(); pick(n); }
    });
  });
  draw('revenue');
  let w = el.clientWidth;
  addEventListener('resize', () => { if (Math.abs(el.clientWidth - w) > 40) { w = el.clientWidth; draw(tabs.find((t) => t.getAttribute('aria-selected') === 'true').dataset.series); } });
})();
</script>
<?= $this->endSection() ?>
