<?php /** Navigasi publik: wordmark, tiga tautan, satu aksi. $brand = tampilkan wordmark (false di hero, karena nama sudah jadi monumen). */ ?>
<nav class="nav" aria-label="Utama">
  <?php if ($brand ?? true): ?><a class="brand" href="<?= site_url('/') ?>">Tiketin</a><?php else: ?><span></span><?php endif ?>
  <button class="menu-btn" type="button" aria-expanded="false" aria-controls="menu">Menu</button>
  <ul id="menu">
    <li><a href="<?= site_url('events') ?>">Semua acara</a></li>
    <li><a href="<?= site_url('/#cara-beli') ?>">Cara beli</a></li>
    <li><a href="<?= site_url('/#tanya') ?>">Bantuan</a></li>
    <?php if (me()): ?>
      <li><a href="<?= site_url('dashboard') ?>"><?= me('role') === 'customer' ? 'Tiket saya' : 'Portal pengelola' ?></a></li>
    <?php else: ?>
      <li><a href="<?= site_url('login') ?>">Masuk</a></li>
    <?php endif ?>
  </ul>
</nav>
