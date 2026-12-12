<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= html_escape($judul) ?> | <?= $this->config->item('nama_toko') ?></title>
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap">
	<style>
		:root { --brand: #ff6a3d; }
		body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f7f7f9; color: #22223b; }
		.navbar { background: #fff; box-shadow: 0 1px 0 rgba(0,0,0,.06); }
		.navbar-brand { font-weight: 800; color: var(--brand) !important; }
		.btn-brand { background: var(--brand); border-color: var(--brand); color: #fff; font-weight: 600; }
		.btn-brand:hover { background: #e85a2f; color: #fff; }
		.text-brand { color: var(--brand); }
		.card { border: 0; border-radius: .75rem; box-shadow: 0 2px 12px rgba(0,0,0,.05); overflow: hidden; }
		.produk-card { transition: transform .15s; }
		.produk-card:hover { transform: translateY(-3px); }
		.harga { font-weight: 800; color: #22223b; }
		.chip { display: inline-block; padding: .35rem .9rem; border-radius: 2rem; background: #fff; border: 1px solid #e3e3ea; color: #555; margin: 0 .35rem .5rem 0; font-size: .875rem; white-space: nowrap; }
		.chip.active, .chip:hover { background: var(--brand); border-color: var(--brand); color: #fff; text-decoration: none; }
		.chips { overflow-x: auto; white-space: nowrap; }
		.stepper { display: flex; justify-content: space-between; position: relative; }
		.stepper::before { content: ''; position: absolute; top: 18px; left: 10%; right: 10%; height: 3px; background: #e3e3ea; }
		.step { text-align: center; position: relative; flex: 1; font-size: .8rem; }
		.step .dot { width: 38px; height: 38px; border-radius: 50%; background: #e3e3ea; color: #888; display: flex; align-items: center; justify-content: center; margin: 0 auto .4rem; position: relative; }
		.step.done .dot { background: var(--brand); color: #fff; }
		.step.done { font-weight: 700; }
	</style>
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-light sticky-top">
	<div class="container">
		<a class="navbar-brand" href="<?= site_url('katalog') ?>"><i class="fas fa-store"></i> <?= $this->config->item('nama_toko') ?></a>
		<a class="btn btn-light position-relative d-lg-none ml-auto mr-2" href="<?= site_url('keranjang') ?>" aria-label="Keranjang">
			<i class="fas fa-shopping-cart"></i><?php if ($jml_keranjang): ?> <span class="badge badge-pill badge-danger"><?= $jml_keranjang ?></span><?php endif; ?>
		</a>
		<button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#nav" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
		<div class="collapse navbar-collapse" id="nav">
			<form class="form-inline my-2 my-lg-0 mx-lg-4 flex-grow-1" action="<?= site_url('katalog') ?>" method="get">
				<div class="input-group w-100">
					<input class="form-control" type="search" name="q" placeholder="Cari produk..." value="<?= html_escape($this->input->get('q')) ?>" aria-label="Cari produk">
					<div class="input-group-append"><button class="btn btn-brand" aria-label="Cari"><i class="fas fa-search"></i></button></div>
				</div>
			</form>
			<ul class="navbar-nav align-items-lg-center">
				<li class="nav-item d-none d-lg-block">
					<a class="nav-link position-relative" href="<?= site_url('keranjang') ?>"><i class="fas fa-shopping-cart fa-lg"></i><?php if ($jml_keranjang): ?> <span class="badge badge-pill badge-danger"><?= $jml_keranjang ?></span><?php endif; ?></a>
				</li>
				<?php if ($user): ?>
				<li class="nav-item dropdown">
					<a class="nav-link dropdown-toggle" href="#" data-toggle="dropdown"><i class="fas fa-user-circle"></i> <?= html_escape($user['nama']) ?></a>
					<div class="dropdown-menu dropdown-menu-right">
						<?php if ($user['role'] === 'admin'): ?>
						<a class="dropdown-item" href="<?= site_url('admin') ?>"><i class="fas fa-tachometer-alt fa-fw"></i> Panel admin</a>
						<?php else: ?>
						<a class="dropdown-item" href="<?= site_url('pesanan') ?>"><i class="fas fa-receipt fa-fw"></i> Pesanan saya</a>
						<?php endif; ?>
						<div class="dropdown-divider"></div>
						<a class="dropdown-item" href="<?= site_url('keluar') ?>"><i class="fas fa-sign-out-alt fa-fw"></i> Keluar</a>
					</div>
				</li>
				<?php else: ?>
				<li class="nav-item"><a class="nav-link" href="<?= site_url('masuk') ?>">Masuk</a></li>
				<li class="nav-item"><a class="btn btn-brand btn-sm ml-lg-2" href="<?= site_url('daftar') ?>">Daftar</a></li>
				<?php endif; ?>
			</ul>
		</div>
	</div>
</nav>
<main class="flex-grow-1 py-4">
<div class="container">
	<?php foreach (array('sukses' => 'success', 'gagal' => 'danger') as $k => $w): if ($this->session->flashdata($k)): ?>
	<div class="alert alert-<?= $w ?> alert-dismissible fade show"><?= html_escape($this->session->flashdata($k)) ?><button type="button" class="close" data-dismiss="alert">&times;</button></div>
	<?php endif; endforeach; ?>
