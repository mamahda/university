<?= $this->extend('layouts/public') ?>
<?= $this->section('title') ?>Masuk · TIKETIN<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?= view('partials/auth_shell_top', ['photo' => 'img/events/jazz.jpg']) ?>
    <h1>Masuk</h1>
    <p>Belum punya akun? <a class="link" href="<?= site_url('register') ?>">Daftar dalam satu menit</a></p>
    <form method="post" action="<?= site_url('login') ?>">
      <?= csrf_field() ?>
      <?= view('partials/flash') ?>
      <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required value="<?= esc(old('email')) ?>"></div>
      <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
      <button class="btn" type="submit">Masuk</button>
      <a class="link" href="<?= site_url('forgot-password') ?>">Lupa password?</a>
    </form>
    <details class="demo">
      <summary>Akun demo (password: password123)</summary>
      <table>
        <?php foreach (['admin@tiketin.test' => 'Super admin', 'organizer@tiketin.test' => 'Penyelenggara', 'officer@tiketin.test' => 'Petugas pintu', 'customer@tiketin.test' => 'Pembeli'] as $mail => $role): ?>
          <tr><td><?= $role ?></td><td><button type="button" data-fill="<?= $mail ?>"><?= $mail ?></button></td></tr>
        <?php endforeach ?>
      </table>
    </details>
  </div>
</main>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
document.querySelectorAll('[data-fill]').forEach((b) => b.addEventListener('click', () => {
  document.getElementById('email').value = b.dataset.fill;
  document.getElementById('password').value = 'password123';
  document.getElementById('password').focus();
}));
</script>
<?= $this->endSection() ?>
