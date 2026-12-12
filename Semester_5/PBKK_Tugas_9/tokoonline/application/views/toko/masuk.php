<div class="row justify-content-center">
	<div class="col-md-6 col-lg-5">
		<div class="card"><div class="card-body p-4 p-md-5">
			<h1 class="h4 font-weight-bold text-center mb-4">Masuk</h1>
			<?= form_open('masuk') ?>
				<div class="form-group">
					<label for="email">Email</label>
					<input id="email" name="email" type="email" class="form-control<?= form_error('email') ? ' is-invalid' : '' ?>" value="<?= set_value('email') ?>">
					<?= form_error('email', '<div class="invalid-feedback">', '</div>') ?>
				</div>
				<div class="form-group">
					<label for="password">Password</label>
					<input id="password" name="password" type="password" class="form-control<?= form_error('password') ? ' is-invalid' : '' ?>">
					<?= form_error('password', '<div class="invalid-feedback">', '</div>') ?>
				</div>
				<button class="btn btn-brand btn-block">Masuk</button>
			<?= form_close() ?>
			<p class="text-center small mt-3 mb-0">Belum punya akun? <a class="text-brand" href="<?= site_url('daftar') ?>">Daftar</a></p>
			<p class="text-center small text-muted mt-2 mb-0">Akun uji: <code>budi@mail.com</code>/<code>budi123</code> &middot; <code>admin@lapak.test</code>/<code>admin123</code></p>
		</div></div>
	</div>
</div>
