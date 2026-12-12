<nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
	<button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3" aria-label="Menu"><i class="fa fa-bars"></i></button>
	<span class="font-weight-bold text-gray-800 d-none d-sm-inline"><?= html_escape($judul) ?></span>
	<ul class="navbar-nav ml-auto">
		<li class="nav-item dropdown no-arrow">
			<a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
				<span class="mr-2 d-none d-lg-inline text-gray-600 small"><?= html_escape($user['nama']) ?></span>
				<span class="badge badge-success"><?= $user['role'] ?></span>
				<i class="fas fa-user-circle fa-lg text-gray-400 ml-2"></i>
			</a>
			<div class="dropdown-menu dropdown-menu-right shadow animated--grow-in" aria-labelledby="userDropdown">
				<span class="dropdown-item-text small text-gray-600">Masuk sebagai <b><?= html_escape($user['username']) ?></b></span>
				<div class="dropdown-divider"></div>
				<a class="dropdown-item" href="<?= site_url('auth/logout') ?>"><i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i> Keluar</a>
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
