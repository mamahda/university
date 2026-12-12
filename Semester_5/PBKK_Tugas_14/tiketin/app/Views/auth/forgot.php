<?= $this->extend('layouts/public') ?>
<?= $this->section('title') ?>Lupa password · TIKETIN<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?= view('partials/auth_shell_top', ['photo' => 'img/events/pameran.jpg']) ?>
    <h1>Lupa password</h1>
    <p>Masukkan email akun Anda. Kami kirim tautan untuk membuat password baru, berlaku 30 menit.</p>
    <form method="post" action="<?= site_url('forgot-password') ?>">
      <?= csrf_field() ?>
      <?= view('partials/flash') ?>
      <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required></div>
      <button class="btn" type="submit">Kirim tautan reset</button>
      <a class="link" href="<?= site_url('login') ?>">Kembali ke halaman masuk</a>
    </form>
  </div>
</main>
<?= $this->endSection() ?>
