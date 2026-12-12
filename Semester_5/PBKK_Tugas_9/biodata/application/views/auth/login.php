<div class="container py-5">
	<div class="row justify-content-center">
		<div class="col-md-6 col-lg-5">
			<div class="card"><div class="card-body p-4 p-md-5">
				<div class="text-center mb-4">
					<i class="fas fa-user-lock fa-3x text-primary mb-3"></i>
					<h1 class="h4 font-weight-bold">Masuk ke panel admin</h1>
					<p class="text-muted small mb-0">Kelola data mahasiswa</p>
				</div>
				<?php if ($this->session->flashdata('error')): ?>
				<div class="alert alert-danger small"><?= html_escape($this->session->flashdata('error')) ?></div>
				<?php endif; ?>
				<?= form_open('auth') ?>
					<div class="form-group">
						<label for="username">Username</label>
						<input id="username" name="username" class="form-control<?= form_error('username') ? ' is-invalid' : '' ?>" value="<?= set_value('username') ?>" autofocus>
						<?= form_error('username', '<div class="invalid-feedback">', '</div>') ?>
					</div>
					<div class="form-group">
						<label for="password">Password</label>
						<input id="password" type="password" name="password" class="form-control<?= form_error('password') ? ' is-invalid' : '' ?>">
						<?= form_error('password', '<div class="invalid-feedback">', '</div>') ?>
					</div>
					<button class="btn btn-primary btn-block font-weight-bold">Masuk</button>
				<?= form_close() ?>
				<p class="small text-muted text-center mt-4 mb-0">Akun uji: <code>admin</code>/<code>admin123</code> &middot; <code>user</code>/<code>user123</code></p>
			</div></div>
		</div>
	</div>
</div>
