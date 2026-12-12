<?= $this->extend('layouts/public') ?>
<?= $this->section('title') ?>Password baru · TIKETIN<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?= view('partials/auth_shell_top', ['photo' => 'img/events/pameran.jpg']) ?>
    <h1>Password baru</h1>
    <form method="post" action="<?= site_url('reset-password') ?>">
      <?= csrf_field() ?>
      <?= view('partials/flash') ?>
      <input type="hidden" name="token" value="<?= esc($token) ?>">
      <div class="field"><label for="password">Password baru</label><input id="password" name="password" type="password" autocomplete="new-password" required aria-describedby="pw-hint"><span class="hint" id="pw-hint">Minimal 8 karakter.</span></div>
      <div class="field"><label for="confirm">Ulangi password</label><input id="confirm" name="confirm" type="password" autocomplete="new-password" required></div>
      <button class="btn" type="submit">Simpan password</button>
    </form>
  </div>
</main>
<?= $this->endSection() ?>
