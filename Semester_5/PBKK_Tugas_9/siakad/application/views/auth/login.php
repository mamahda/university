<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Masuk | SIAKAD</title>
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
	<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Nunito:400,700,800">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/startbootstrap-sb-admin-2@4.1.4/css/sb-admin-2.min.css">
</head>
<body class="bg-gradient-success">
<div class="container">
	<div class="row justify-content-center">
		<div class="col-xl-5 col-lg-6 col-md-8">
			<div class="card o-hidden border-0 shadow-lg my-5"><div class="card-body p-4 p-sm-5">
				<div class="text-center mb-4">
					<i class="fas fa-university fa-3x text-success mb-3"></i>
					<h1 class="h4 text-gray-900 font-weight-bold">SIAKAD</h1>
					<p class="small text-muted mb-0">Sistem Informasi Akademik &middot; Periode <?= html_escape($this->config->item('periode_aktif')) ?></p>
				</div>
				<?php if ($this->session->flashdata('error')): ?>
				<div class="alert alert-danger small"><?= html_escape($this->session->flashdata('error')) ?></div>
				<?php endif; ?>
				<?= form_open('auth', array('class' => 'user')) ?>
					<div class="form-group">
						<input name="username" class="form-control form-control-user<?= form_error('username') ? ' is-invalid' : '' ?>" placeholder="NIM / NIDN / username" value="<?= set_value('username') ?>" aria-label="Username" autofocus>
						<?= form_error('username', '<div class="invalid-feedback pl-3">', '</div>') ?>
					</div>
					<div class="form-group">
						<input type="password" name="password" class="form-control form-control-user<?= form_error('password') ? ' is-invalid' : '' ?>" placeholder="Password" aria-label="Password">
						<?= form_error('password', '<div class="invalid-feedback pl-3">', '</div>') ?>
					</div>
					<button class="btn btn-success btn-user btn-block font-weight-bold">Masuk</button>
				<?= form_close() ?>
				<hr>
				<div class="small text-muted">
					<b>Akun uji</b><br>
					Admin: <code>admin</code> / <code>admin123</code><br>
					Dosen: <code>0410018801</code> / <code>0410018801</code><br>
					Mahasiswa: <code>2021001</code> / <code>2021001</code>
				</div>
			</div></div>
		</div>
	</div>
</div>
</body>
</html>
