<?= $this->extend('layouts/public') ?>
<?= $this->section('title') ?><?= esc($e['event_name']) ?> · TIKETIN<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $fee = (float) setting('admin_fee', 5000); $sellable = array_filter($tickets, static fn ($t) => \App\Services\BookingService::saleBlock($t) === null); ?>
<div class="bar"><?= view('partials/nav') ?></div>
<main id="isi">
  <div class="page-head" style="padding-bottom:24px"><a class="link" href="<?= site_url('events') ?>">← Semua acara</a></div>
  <?= view('partials/flash') ?>
  <article class="detail">
    <div class="poster rv"><div class="ph"><img src="<?= poster_url($e['poster']) ?>" alt="Poster <?= esc($e['event_name']) ?>" width="900" height="1125"></div></div>
    <div class="info">
      <h1 class="rv"><?= esc($e['event_name']) ?></h1>
      <div class="facts rv">
        <span><?= esc(tgl($e['event_date'])) ?></span>
        <span class="num"><?= jam($e['start_time']) ?><?= $e['end_time'] ? '–' . jam($e['end_time']) : '' ?> WIB</span>
        <span><?= esc($e['venue']) ?><?= $e['address'] ? ', ' . esc($e['address']) : '' ?></span>
        <span class="by"><?= esc($e['category_name']) ?> · diselenggarakan <?= esc($e['organizer']) ?></span>
      </div>
      <p class="about rv"><?= nl2br(esc($e['description'])) ?></p>

      <section class="picker rv" data-picker data-fee="<?= $fee ?>" aria-labelledby="pilih">
        <h2 id="pilih"><?= $past ? 'Acara sudah berlangsung' : 'Pilih tiket' ?></h2>
        <?php if ($past): ?>
          <p>Penjualan tiket untuk acara ini sudah ditutup.</p>
        <?php elseif (! $tickets): ?>
          <p>Penyelenggara belum membuka penjualan tiket.</p>
        <?php else: ?>
        <ul class="tix">
          <?php foreach ($tickets as $t): $left = stock_left($t); $block = \App\Services\BookingService::saleBlock($t); ?>
            <li <?= $block ? '' : 'data-tc="' . $t['id'] . '" data-price="' . (float) $t['price'] . '" data-max="' . min($left, (int) $t['max_per_order']) . '"' ?>>
              <div>
                <div class="name"><?= esc($t['ticket_name']) ?></div>
                <div class="meta num"><?= rupiah($t['price']) ?> ·
                  <?php if ($block): ?><?= esc($block) ?>
                  <?php else: ?><span class="<?= $left <= 10 ? 'low' : '' ?>">sisa <?= $left ?></span> · maks. <?= (int) $t['max_per_order'] ?> per pesanan<?php endif ?>
                </div>
              </div>
              <?php if ($block): ?><span class="blocked"><?= $block === 'Habis' ? 'Habis' : 'Tidak tersedia' ?></span>
              <?php else: ?>
              <div class="stepper">
                <button type="button" data-dec aria-label="Kurangi <?= esc($t['ticket_name']) ?>">−</button>
                <output aria-live="polite" aria-label="Jumlah <?= esc($t['ticket_name']) ?>">0</output>
                <button type="button" data-inc aria-label="Tambah <?= esc($t['ticket_name']) ?>">+</button>
              </div>
              <?php endif ?>
            </li>
          <?php endforeach ?>
        </ul>
        <div class="sum-row"><span data-count>Belum ada tiket</span><span data-sub>Rp0</span></div>
        <div class="sum-row"><span>Biaya layanan per pesanan</span><span data-fee>Rp0</span></div>
        <div class="sum-row total"><span>Total</span><span data-total>Rp0</span></div>
        <?php if ($sellable): ?>
          <a class="btn quiet" data-go data-base="<?= site_url('my/checkout/' . $e['slug']) ?>" href="<?= site_url('my/checkout/' . $e['slug']) ?>" aria-disabled="true">Lanjut ke data pemesan</a>
        <?php endif ?>
        <?php endif ?>
      </section>
    </div>
  </article>
  <?php if ($others): ?>
  <section class="others" aria-labelledby="lain">
    <h2 class="section-head rv" id="lain">Acara lain</h2>
    <div class="others-row">
      <?php foreach ($others as $o): ?>
        <a class="rv" href="<?= site_url('events/' . $o['slug']) ?>">
          <div class="ph"><img src="<?= poster_url($o['poster']) ?>" alt="" loading="lazy" width="600" height="450"></div>
          <b><?= esc($o['event_name']) ?></b>
          <span class="muted"><?= esc(tgl($o['event_date'])) ?> · mulai <?= rupiah($o['min_price']) ?></span>
        </a>
      <?php endforeach ?>
    </div>
  </section>
  <?php endif ?>
</main>
<?= view('partials/footer', ['slim' => true]) ?>
<?= $this->endSection() ?>
