<?= $this->extend('layouts/public') ?>
<?= $this->section('title') ?>Daftar · TIKETIN<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?= view('partials/auth_shell_top', ['photo' => 'img/events/kuliner.jpg']) ?>
    <h1>Buat akun</h1>
    <p>Sudah punya akun? <a class="link" href="<?= site_url('login') ?>">Masuk</a></p>
    <form method="post" action="<?= site_url('register') ?>" novalidate>
      <?= csrf_field() ?>
      <?php foreach (['success', 'error'] as $k): if ($m = session()->getFlashdata($k)): ?><p class="flash <?= $k ?>"><?= esc($m) ?></p><?php endif; endforeach ?>
      <div class="field"><label for="name">Nama lengkap</label><input id="name" name="name" autocomplete="name" required value="<?= esc(old('name')) ?>" aria-describedby="name-err"><?= view('partials/err', ['f' => 'name']) ?></div>
      <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required value="<?= esc(old('email')) ?>" aria-describedby="email-err"><?= view('partials/err', ['f' => 'email']) ?></div>
      <div class="field"><label for="phone">Nomor HP</label><input id="phone" name="phone" type="tel" autocomplete="tel" value="<?= esc(old('phone')) ?>" aria-describedby="phone-err"><?= view('partials/err', ['f' => 'phone']) ?></div>
      <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="new-password" required aria-describedby="pw-hint password-err"><span class="hint" id="pw-hint">Minimal 8 karakter.</span><?= view('partials/err', ['f' => 'password']) ?></div>
      <div class="field"><label for="confirm">Ulangi password</label><input id="confirm" name="confirm" type="password" autocomplete="new-password" required aria-describedby="confirm-err"><?= view('partials/err', ['f' => 'confirm']) ?></div>
      <button class="btn" type="submit">Buat akun</button>
    </form>
  </div>
</main>
<?= $this->endSection() ?>
