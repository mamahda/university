<?= $this->extend('layouts/public') ?>
<?= $this->section('title') ?>Semua acara · TIKETIN<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="bar"><?= view('partials/nav') ?></div>
<main id="isi">
  <header class="page-head">
    <h1>Semua acara</h1>
    <p>Acara yang sedang dijual di Surabaya, diurutkan dari yang paling dekat. Harga yang tertera adalah tiket termurah.</p>
  </header>
  <?= view('partials/flash') ?>
  <form class="filter" method="get" action="<?= site_url('events') ?>" role="search">
    <label class="q">Cari
      <input type="search" name="q" value="<?= esc($f['q'] ?? '') ?>" placeholder="Nama acara, tempat, atau kota">
    </label>
    <label>Kategori
      <select name="category">
        <option value="">Semua kategori</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= $c['id'] ?>" <?= ($f['category'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option>
        <?php endforeach ?>
      </select>
    </label>
    <label>Dari tanggal <input type="date" name="from" value="<?= esc($f['from'] ?? '') ?>"></label>
    <label>Sampai <input type="date" name="to" value="<?= esc($f['to'] ?? '') ?>"></label>
    <label>Urutkan
      <select name="sort">
        <?php foreach (['date' => 'Tanggal terdekat', 'price' => 'Harga termurah', 'newest' => 'Baru ditambahkan'] as $k => $v): ?>
          <option value="<?= $k ?>" <?= ($f['sort'] ?? 'date') === $k ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach ?>
      </select>
    </label>
    <button class="btn ink" type="submit">Terapkan</button>
  </form>

  <section class="results" aria-labelledby="hasil">
    <h2 class="sr" id="hasil">Hasil pencarian</h2>
    <p class="count num"><?= $total ?> acara<?= ($f['q'] ?? '') !== '' ? ' untuk “' . esc($f['q']) . '”' : '' ?></p>
    <?php if (! $events): ?>
      <p class="empty-state">Tidak ada acara yang cocok. Coba hapus filter tanggal atau cari dengan kata lain. <a class="link" href="<?= site_url('events') ?>">Tampilkan semua</a></p>
    <?php else: ?>
    <div class="event-list">
      <?php foreach ($events as $e): ?>
        <a class="event-row rv" href="<?= site_url('events/' . $e['slug']) ?>">
          <div class="ph"><img src="<?= poster_url($e['poster']) ?>" alt="" loading="lazy" width="600" height="750"></div>
          <div>
            <p class="when"><?= esc(tgl($e['event_date'])) ?></p>
            <h2><?= esc($e['event_name']) ?></h2>
            <dl>
              <dt class="sr">Tempat</dt><dd><?= esc($e['venue']) ?></dd>
              <dt class="sr">Jam</dt><dd class="num"><?= jam($e['start_time']) ?><?= $e['end_time'] ? '–' . jam($e['end_time']) : '' ?> WIB</dd>
              <dt class="sr">Kategori</dt><dd class="muted"><?= esc($e['category_name']) ?></dd>
            </dl>
            <p class="price num">Mulai <?= rupiah($e['min_price']) ?> · <?= (int) $e['stock'] > 0 ? 'sisa ' . number_format((int) $e['stock'], 0, ',', '.') : 'habis' ?></p>
          </div>
        </a>
      <?php endforeach ?>
    </div>
    <?php if ($pages > 1): ?>
      <nav class="pager" aria-label="Halaman">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
          <?php if ($i === $page): ?><span aria-current="page"><?= $i ?></span>
          <?php else: ?><a href="<?= site_url('events') . '?' . http_build_query(array_filter($f) + ['page' => $i]) ?>"><?= $i ?></a><?php endif ?>
        <?php endfor ?>
      </nav>
    <?php endif ?>
    <?php endif ?>
  </section>
</main>
<?= view('partials/footer', ['slim' => true]) ?>
<?= $this->endSection() ?>
