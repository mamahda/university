<div class="row justify-content-center">
	<div class="col-md-7 col-lg-6">
		<div class="card"><div class="card-body p-4 p-md-5">
			<h1 class="h4 font-weight-bold text-center mb-4">Buat akun pelanggan</h1>
			<?= form_open('daftar') ?>
				<?php foreach (array(
					'nama' => array('Nama lengkap', 'text'), 'email' => array('Email', 'email'), 'telepon' => array('Telepon', 'tel'),
					'password' => array('Password (min. 6 karakter)', 'password'), 'password2' => array('Ulangi password', 'password'),
				) as $f => $d): ?>
				<div class="form-group">
					<label for="<?= $f ?>"><?= $d[0] ?></label>
					<input id="<?= $f ?>" name="<?= $f ?>" type="<?= $d[1] ?>" class="form-control<?= form_error($f) ? ' is-invalid' : '' ?>" value="<?= $d[1] === 'password' ? '' : set_value($f) ?>">
					<?= form_error($f, '<div class="invalid-feedback">', '</div>') ?>
				</div>
				<?php endforeach; ?>
				<button class="btn btn-brand btn-block">Daftar</button>
			<?= form_close() ?>
			<p class="text-center small mt-3 mb-0">Sudah punya akun? <a class="text-brand" href="<?= site_url('masuk') ?>">Masuk</a></p>
		</div></div>
	</div>
</div>
