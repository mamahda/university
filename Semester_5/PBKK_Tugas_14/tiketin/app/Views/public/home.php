<?= $this->extend('layouts/public') ?>
<?= $this->section('title') ?>TIKETIN · Tiket acara di Surabaya<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$kinds = [
    ['Konser & Pertunjukan', '', 'Gamelan, jazz, teater', 'k1'],
    ['Seminar & Workshop', 'img/events/batik.jpg', 'Kelas kecil, bawa pulang karya', 'k2'],
    ['Festival & Pameran', 'img/events/kuliner.jpg', 'Bazar, kuliner, galeri', 'k3'],
    ['Komunitas', 'img/events/lari.jpg', 'Lari pagi, kopdar, bakti sosial', 'k4'],
];
$catId = array_column($categories, 'id', 'category_name');
?>
<header class="hero">
  <div class="hero-photo">
    <?= view('partials/nav', ['brand' => false]) ?>
    <img src="<?= base_url('img/events/hero-crowd.jpg') ?>" alt="Penonton memadati konser malam di depan panggung yang terang" width="1600" height="1067" fetchpriority="high">
  </div>
  <div class="tear" aria-hidden="true"><span></span></div>
  <div class="hero-band">
    <div class="hero-row">
      <p><strong>Tiket seminar, konser, workshop, dan festival di Surabaya.</strong> Pilih kursi, bayar dalam 15 menit, masuk dengan QR di ponsel.</p>
      <a class="btn" href="<?= site_url('events') ?>">Cari acara</a>
    </div>
    <h1 class="monument">Tiketin</h1>
  </div>
</header>

<main id="isi">
  <section class="section lineup" aria-labelledby="jadwal">
    <h2 class="section-head rv" id="jadwal">Jadwal terdekat</h2>
    <?php if (! $events): ?>
      <p class="lead">Belum ada acara yang tayang. Penyelenggara sedang menyiapkan jadwal berikutnya.</p>
    <?php else: ?>
    <ol class="rows-poster">
      <?php foreach ($events as $e): $low = $e['stock'] !== null && $e['quota'] > 0 && $e['stock'] / $e['quota'] < 0.25; ?>
      <li class="rv">
        <a href="<?= site_url('events/' . $e['slug']) ?>">
          <span class="day"><?= esc(strtoupper(substr(tgl($e['event_date']), 0, 3)) . ' ' . date('j', strtotime($e['event_date'])) . ' ' . strtoupper(explode(' ', tgl($e['event_date']))[2])) ?></span>
          <span class="fact">
            <b><?= esc($e['event_name']) ?></b>
            <?= esc($e['venue']) ?>, <?= jam($e['start_time']) ?><br>
            <span class="num">Mulai <?= rupiah($e['min_price']) ?></span> ·
            <span class="seats num<?= $low ? ' low' : '' ?>"><?= (int) $e['stock'] > 0 ? 'sisa ' . number_format((int) $e['stock'], 0, ',', '.') . ' tiket' : 'habis' ?></span>
          </span>
        </a>
      </li>
      <?php endforeach ?>
    </ol>
    <div class="after rv">
      <a class="btn quiet" href="<?= site_url('events') ?>">Semua acara</a>
      <span>Sisa tiket dihitung langsung dari pesanan yang masuk.</span>
    </div>
    <?php endif ?>
  </section>

  <section class="section kinds" aria-labelledby="jenis">
    <h2 class="section-head rv" id="jenis">Lima jenis acara</h2>
    <p class="lead rv">Dari kelas mencanting untuk empat belas orang sampai festival kuliner untuk delapan ratus. Satu akun, satu cara bayar.</p>
    <?php foreach ($kinds as [$name, $img, $sub, $cls]): ?>
      <figure class="<?= $cls ?> rv">
        <a href="<?= site_url('events?category=' . ($catId[$name] ?? '')) ?>">
          <?php if ($cls === 'k1'): ?>
          <div class="ph"><video src="<?= base_url('img/events/saron.webm') ?>" poster="<?= base_url('img/events/saron-poster.jpg') ?>" muted loop playsinline autoplay preload="metadata" aria-label="Tangan memukul bilah saron gamelan"></video></div>
          <?php else: ?>
          <div class="ph"><img src="<?= base_url($img) ?>" alt="" loading="lazy" width="1600" height="1067"></div>
          <?php endif ?>
          <figcaption><?= esc($name) ?> <span><?= esc($sub) ?></span></figcaption>
        </a>
      </figure>
    <?php endforeach ?>
  </section>

  <section class="section howto" id="cara-beli" aria-labelledby="cara">
    <div class="rv">
      <h2 class="section-head" id="cara">Cara beli</h2>
      <p>Tiket Anda ditahan selama 15 menit setelah memesan, jadi tidak ada orang lain yang bisa mengambilnya selama Anda membayar.</p>
    </div>
    <div class="slip rv">
      <h3>Di rumah</h3>
      <ul>
        <li>Pilih acara dan jumlah tiket <span class="dots"></span><span class="t">1 menit</span></li>
        <li>Isi nama pemesan dan peserta <span class="dots"></span><span class="t">2 menit</span></li>
      </ul>
      <h3>Saat membayar</h3>
      <ul>
        <li>Pilih VA, QRIS, atau e-wallet <span class="dots"></span><span class="t">30 detik</span></li>
        <li>Bayar sebelum batas waktu <span class="dots"></span><span class="t">maks. 15 menit</span></li>
        <li>E-ticket ber-QR terbit <span class="dots"></span><span class="t">seketika</span></li>
      </ul>
      <h3>Di pintu masuk</h3>
      <ul>
        <li>Tunjukkan QR ke petugas <span class="dots"></span><span class="t">3 detik</span></li>
      </ul>
      <div class="result"><span>Anda memegang e-ticket</span><span class="num">±19 menit</span></div>
    </div>
  </section>

  <section class="wrap features" aria-labelledby="fitur">
    <h2 id="fitur" class="rv">Siapa memakai apa</h2>
    <div class="col rv">
      <h3>Pembeli</h3>
      <ul>
        <li tabindex="0" data-x="Cari berdasarkan nama, tempat, kategori, atau tanggal.">Pencarian dan filter acara</li>
        <li tabindex="0" data-x="Harga, kuota, dan sisa tiket per kategori, terlihat sebelum login.">Sisa tiket langsung</li>
        <li tabindex="0" data-x="Setiap tiket boleh atas nama orang yang berbeda.">Nama per peserta</li>
        <li tabindex="0" data-x="Stok ditahan selama batas bayar, lalu dilepas otomatis jika tidak dibayar.">Tiket ditahan 15 menit</li>
        <li tabindex="0" data-x="Virtual account BCA dan Mandiri, QRIS, atau e-wallet.">Empat cara bayar</li>
        <li tabindex="0" data-x="QR unik per tiket, bisa diunduh sebagai PDF.">E-ticket QR dan PDF</li>
        <li tabindex="0" data-x="Semua pesanan dan bukti bayar ada di akun Anda.">Riwayat dan bukti bayar</li>
      </ul>
      <p class="sum">Dari mencari acara sampai menyimpan e-ticket di ponsel.</p>
    </div>
    <div class="col rv">
      <h3>Penyelenggara</h3>
      <ul>
        <li tabindex="0" data-x="Poster, jadwal, lokasi, deskripsi, dan status tayang.">Kelola acara</li>
        <li tabindex="0" data-x="Harga, kuota, maksimal per pesanan, dan periode jual.">Kategori tiket</li>
        <li tabindex="0" data-x="Pilih siapa yang memindai QR di pintu acara Anda.">Tugaskan petugas</li>
        <li tabindex="0" data-x="Pesanan, pembayaran, dan tiket per acara.">Pantau transaksi</li>
        <li tabindex="0" data-x="Penjualan harian dan kuota per kategori.">Dasbor penjualan</li>
        <li tabindex="0" data-x="Penjualan, kehadiran, dan transaksi dalam PDF atau Excel.">Laporan PDF dan Excel</li>
      </ul>
      <p class="sum">Satu tempat untuk acara, kuota, dan laporan.</p>
    </div>
    <div class="col rv">
      <h3>Petugas pintu</h3>
      <ul>
        <li tabindex="0" data-x="Kamera ponsel membaca QR; kode tiket bisa diketik jika QR rusak.">Pindai dengan kamera</li>
        <li tabindex="0" data-x="Tiket yang sudah dipakai ditolak, lengkap dengan jam masuknya.">Tolak tiket ganda</li>
        <li tabindex="0" data-x="Tiket acara lain, belum lunas, atau dibatalkan ikut ditolak.">Cek acara dan pembayaran</li>
        <li tabindex="0" data-x="Jumlah yang sudah masuk dibanding tiket terbit, diperbarui tiap pindai.">Rekap kehadiran</li>
      </ul>
      <p class="sum">Pintu masuk yang tidak bisa dibobol tangkapan layar.</p>
    </div>
    <p class="explain" aria-live="polite">Arahkan ke salah satu kemampuan untuk melihat penjelasannya.</p>
  </section>

  <section class="section faq" id="tanya" aria-labelledby="faq">
    <h2 class="section-head rv" id="faq">Yang sering ditanyakan</h2>
    <div class="qs">
      <details class="rv"><summary>Bagaimana kalau saya tidak sempat membayar?</summary><p>Pesanan otomatis kedaluwarsa setelah batas waktu (15 menit) dan tiketnya kembali ke stok. Anda bisa memesan ulang selama tiket masih ada.</p></details>
      <details class="rv"><summary>Di mana e-ticket saya?</summary><p>Di menu Tiket saya setelah pembayaran terverifikasi. Setiap tiket punya QR sendiri dan bisa diunduh sebagai PDF.</p></details>
      <details class="rv"><summary>Bolehkah satu pesanan untuk beberapa orang?</summary><p>Boleh, sampai batas per pesanan yang ditetapkan penyelenggara. Isi nama tiap peserta saat checkout; nama itu tercetak di tiketnya.</p></details>
      <details class="rv"><summary>Apa yang terjadi kalau QR saya difoto orang lain?</summary><p>QR hanya bisa dipakai sekali. Pemindaian kedua ditolak dan petugas melihat jam tiket itu pertama kali dipakai.</p></details>
      <details class="rv"><summary>Apakah ada biaya tambahan?</summary><p>Ada biaya layanan <?= rupiah(setting('admin_fee', 5000)) ?> per pesanan, bukan per tiket. Totalnya terlihat sebelum Anda membayar.</p></details>
      <details class="rv"><summary>Saya penyelenggara. Bagaimana menjual tiket di sini?</summary><p>Hubungi <?= esc(setting('support_email', 'bantuan@tiketin.test')) ?> untuk akun penyelenggara. Setelah itu Anda bisa membuat acara, kategori tiket, dan menugaskan petugas pintu sendiri.</p></details>
    </div>
  </section>
</main>
<?= view('partials/footer') ?>
<?= $this->endSection() ?>
