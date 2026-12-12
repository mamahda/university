<?php
/** Shell portal: bingkai L (sidebar + top bar) dan sheet putih. Menu dibentuk dari role. */
$role = me('role');
$path = '/' . trim(uri_string(), '/');
$ico  = static function (string $n): string {
    $p = [
        'home'   => 'M3 10.5 12 3l9 7.5V21h-6v-6H9v6H3z',
        'cal'    => 'M4 5h16v16H4zM4 9h16M8 3v4M16 3v4',
        'ticket' => 'M3 7h18v3a2 2 0 0 0 0 4v3H3v-3a2 2 0 0 0 0-4zM14 7v10',
        'cart'   => 'M4 5h16l-2 9H6zM6 14l-2-9M8 19h.01M17 19h.01',
        'card'   => 'M3 6h18v12H3zM3 10h18M7 15h4',
        'scan'   => 'M4 8V4h4M16 4h4v4M20 16v4h-4M8 20H4v-4M7 12h10',
        'chart'  => 'M4 20V10M10 20V4M16 20v-7M22 20H2',
        'users'  => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21a7 7 0 0 1 14 0M17 11a3 3 0 1 0 0-6M22 21a6 6 0 0 0-4-5.6',
        'tag'    => 'M3 12V3h9l9 9-9 9zM7.5 7.5h.01',
        'gear'   => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1A1.7 1.7 0 0 0 4.6 9a1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z',
        'list'   => 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01',
        'user'   => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0',
        'search' => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4',
        'out'    => 'M15 4h4v16h-4M10 8l-4 4 4 4M6 12h11',
    ][$n] ?? '';

    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $p . '"/></svg>';
};

$pendingCount = $role === 'customer'
    ? db_connect()->table('bookings')->where(['user_id' => me('id'), 'status' => 'Pending'])->countAllResults()
    : 0;

$menu = match ($role) {
    'customer' => [
        ['', [['/my', 'home', 'Beranda'], ['/events', 'search', 'Cari acara'], ['/my/bookings', 'cart', 'Pesanan', $pendingCount ?: null], ['/my/tickets', 'ticket', 'Tiket saya'], ['/my/profile', 'user', 'Profil']]],
    ],
    'officer' => [
        ['', [['/admin', 'home', 'Beranda'], ['/admin/checkin', 'scan', 'Pindai tiket']]],
    ],
    default => array_values(array_filter([
        ['', [['/admin', 'home', 'Beranda'], ['/admin/events', 'cal', 'Acara'], ['/admin/checkin', 'scan', 'Pindai tiket']]],
        ['Transaksi', [['/admin/bookings', 'cart', 'Pesanan'], ['/admin/payments', 'card', 'Pembayaran'], ['/admin/e-tickets', 'ticket', 'E-ticket'], ['/admin/reports', 'chart', 'Laporan']]],
        $role === 'admin' ? ['Pengaturan', [['/admin/users', 'users', 'Pengguna'], ['/admin/categories', 'tag', 'Kategori acara'], ['/admin/settings', 'gear', 'Pengaturan'], ['/admin/activity', 'list', 'Log aktivitas']]] : null,
    ])),
};
$roleName = ['admin' => 'Super admin', 'organizer' => 'Penyelenggara', 'officer' => 'Petugas pintu', 'customer' => 'Pembeli'][$role] ?? $role;
$initials = implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), array_slice(explode(' ', (string) me('name')), 0, 2)));
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?= csrf_hash() ?>">
<title><?= esc($this->renderSection('title')) ?> · TIKETIN</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%23456f3a'/%3E%3Cpath d='M8 9h16v4H18v11h-4V13H8z' fill='%23fff'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Chivo:wght@400;500;600;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body>
<div class="app">
  <aside class="sidebar" id="sidebar" aria-label="Navigasi portal">
    <a class="brand" href="<?= site_url('dashboard') ?>"><span class="mark" aria-hidden="true">T</span><span><b>Tiketin</b><small><?= $role === 'customer' ? 'Akun pembeli' : 'Portal ' . strtolower($roleName) ?></small></span></a>
    <button class="btn ghost menu-close" type="button">Tutup menu</button>
    <?php foreach ($menu as [$group, $items]): ?>
      <?php if ($group): ?><div class="group-label"><?= $group ?></div><?php endif ?>
      <?php foreach ($items as $it): [$href, $icon, $label] = $it; $cur = $href === $path || ($href !== '/admin' && $href !== '/my' && str_starts_with($path, $href)); ?>
        <a class="nav-item" href="<?= site_url(ltrim($href, '/')) ?>" <?= $cur ? 'aria-current="page"' : '' ?>><?= $ico($icon) ?><?= $label ?><?php if (! empty($it[3])): ?><span class="count" aria-label="<?= $it[3] ?> menunggu bayar"><?= $it[3] ?></span><?php endif ?></a>
      <?php endforeach ?>
    <?php endforeach ?>
    <div class="bottom">
      <div class="user-row">
        <span class="avatar" aria-hidden="true"><?= esc(strtoupper($initials)) ?></span>
        <span class="who"><?= esc(me('name')) ?><span><?= $roleName ?></span></span>
        <form method="post" action="<?= site_url('logout') ?>"><?= csrf_field() ?><button class="btn ghost sm" type="submit" aria-label="Keluar" title="Keluar"><?= $ico('out') ?></button></form>
      </div>
    </div>
  </aside>
  <div class="main">
    <header class="topbar">
      <button class="btn ghost menu-toggle" type="button" aria-controls="sidebar" aria-expanded="false">Menu</button>
      <a class="topbar-title" href="<?= site_url('dashboard') ?>"><span class="mark" aria-hidden="true">T</span>Tiketin</a>
      <?php if (in_array($role, ['admin', 'organizer'], true)): ?>
        <form class="search" method="get" action="<?= site_url('admin/bookings') ?>" role="search">
          <?= $ico('search') ?><label class="sr" for="gq">Cari pesanan</label>
          <input id="gq" name="q" placeholder="Cari kode booking, nama, atau email pemesan" value="<?= esc($_GET['q'] ?? '') ?>">
        </form>
      <?php endif ?>
      <div class="right"><a class="site" href="<?= site_url('/') ?>">Lihat situs</a></div>
    </header>
    <main class="sheet canvas" id="isi">
      <?php foreach (['success', 'error'] as $k): if ($m = session()->getFlashdata($k)): ?>
        <p class="flash <?= $k ?>" role="<?= $k === 'error' ? 'alert' : 'status' ?>"><?= esc($m) ?></p>
      <?php endif; endforeach ?>
      <?php if ($errs = session()->getFlashdata('errors')): ?>
        <div class="flash error" role="alert"><?= implode('<br>', array_map('esc', (array) $errs)) ?></div>
      <?php endif ?>
      <?= $this->renderSection('content') ?>
    </main>
  </div>
</div>
<style>.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}</style>
<script>
document.querySelector('.menu-toggle').addEventListener('click', (e) => {
  const open = document.getElementById('sidebar').classList.toggle('open');
  e.currentTarget.setAttribute('aria-expanded', String(open));
});
document.querySelector('.menu-close').addEventListener('click', () => document.getElementById('sidebar').classList.remove('open'));
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') document.getElementById('sidebar').classList.remove('open'); });
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
