<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<title><?= html_escape($judul) ?> | Admin Lapak Kampus</title>
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
	<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Nunito:300,400,600,700,800,900">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/startbootstrap-sb-admin-2@4.1.4/css/sb-admin-2.min.css">
	<style>
		@media (max-width: 767.98px) { .sidebar.toggled { width: 0 !important; overflow: hidden; } }
	</style>
</head>
<body id="page-top">
<div id="wrapper">
<?php $menu = array(
	'dashboard' => array('admin', 'fa-tachometer-alt', 'Dashboard'),
	'pesanan'   => array('admin/pesanan', 'fa-receipt', 'Pesanan'),
	'produk'    => array('admin/produk', 'fa-box', 'Produk'),
	'kategori'  => array('admin/kategori', 'fa-tags', 'Kategori'),
	'pelanggan' => array('admin/pelanggan', 'fa-users', 'Pelanggan'),
); ?>
<ul class="navbar-nav bg-gradient-warning sidebar sidebar-dark accordion" id="accordionSidebar">
	<a class="sidebar-brand d-flex align-items-center justify-content-center" href="<?= site_url('admin') ?>">
		<div class="sidebar-brand-icon"><i class="fas fa-store"></i></div>
		<div class="sidebar-brand-text mx-3">Lapak Admin</div>
	</a>
	<hr class="sidebar-divider my-0">
	<?php foreach ($menu as $k => $m): ?>
	<li class="nav-item<?= $aktif === $k ? ' active' : '' ?>">
		<a class="nav-link" href="<?= site_url($m[0]) ?>"><i class="fas fa-fw <?= $m[1] ?>"></i> <span><?= $m[2] ?></span></a>
	</li>
	<?php endforeach; ?>
	<hr class="sidebar-divider">
	<li class="nav-item"><a class="nav-link" href="<?= site_url('katalog') ?>"><i class="fas fa-fw fa-globe"></i> <span>Lihat toko</span></a></li>
	<li class="nav-item"><a class="nav-link" href="<?= site_url('keluar') ?>"><i class="fas fa-fw fa-sign-out-alt"></i> <span>Keluar</span></a></li>
	<hr class="sidebar-divider d-none d-md-block">
	<div class="text-center d-none d-md-inline"><button class="rounded-circle border-0" id="sidebarToggle" aria-label="Ciutkan menu"></button></div>
</ul>
<div id="content-wrapper" class="d-flex flex-column">
<div id="content">
<nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
	<button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3" aria-label="Menu"><i class="fa fa-bars"></i></button>
	<span class="font-weight-bold text-gray-800 d-none d-sm-inline"><?= html_escape($judul) ?></span>
	<ul class="navbar-nav ml-auto">
		<li class="nav-item dropdown no-arrow">
			<a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
				<span class="mr-2 d-none d-lg-inline text-gray-600 small"><?= html_escape($user['nama']) ?></span>
				<span class="badge badge-warning">admin</span>
				<i class="fas fa-user-circle fa-lg text-gray-400 ml-2"></i>
			</a>
			<div class="dropdown-menu dropdown-menu-right shadow animated--grow-in" aria-labelledby="userDropdown">
				<span class="dropdown-item-text small text-gray-600">Masuk sebagai <b><?= html_escape($user['email']) ?></b></span>
				<div class="dropdown-divider"></div>
				<a class="dropdown-item" href="<?= site_url('keluar') ?>"><i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i> Keluar</a>
			</div>
		</li>
	</ul>
</nav>
<div class="container-fluid">
	<?php if ($this->session->flashdata('sukses')): ?>
	<div class="alert alert-success alert-dismissible fade show"><?= html_escape($this->session->flashdata('sukses')) ?><button type="button" class="close" data-dismiss="alert">&times;</button></div>
	<?php endif; ?>
	<?php if ($this->session->flashdata('gagal')): ?>
	<div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-triangle"></i> <?= html_escape($this->session->flashdata('gagal')) ?><button type="button" class="close" data-dismiss="alert">&times;</button></div>
	<?php endif; ?>
