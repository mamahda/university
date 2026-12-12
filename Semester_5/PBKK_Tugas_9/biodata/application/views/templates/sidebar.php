<ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
	<a class="sidebar-brand d-flex align-items-center justify-content-center" href="<?= site_url('dashboard') ?>">
		<div class="sidebar-brand-icon"><i class="fas fa-id-card"></i></div>
		<div class="sidebar-brand-text mx-3">Biodata</div>
	</a>
	<hr class="sidebar-divider my-0">
	<li class="nav-item<?= $aktif === 'dashboard' ? ' active' : '' ?>">
		<a class="nav-link" href="<?= site_url('dashboard') ?>"><i class="fas fa-fw fa-tachometer-alt"></i> <span>Dashboard</span></a>
	</li>
	<hr class="sidebar-divider">
	<div class="sidebar-heading">Data</div>
	<li class="nav-item<?= $aktif === 'mahasiswa' && $this->router->fetch_method() === 'index' ? ' active' : '' ?>">
		<a class="nav-link" href="<?= site_url('mahasiswa') ?>"><i class="fas fa-fw fa-users"></i> <span>Data Mahasiswa</span></a>
	</li>
	<li class="nav-item<?= $aktif === 'mahasiswa' && $this->router->fetch_method() === 'tambah' ? ' active' : '' ?>">
		<a class="nav-link" href="<?= site_url('mahasiswa/tambah') ?>"><i class="fas fa-fw fa-user-plus"></i> <span>Tambah Mahasiswa</span></a>
	</li>
	<hr class="sidebar-divider">
	<div class="sidebar-heading">Publik</div>
	<li class="nav-item">
		<a class="nav-link" href="<?= site_url('welcome') ?>"><i class="fas fa-fw fa-globe"></i> <span>Halaman Welcome</span></a>
	</li>
	<hr class="sidebar-divider d-none d-md-block">
	<div class="text-center d-none d-md-inline"><button class="rounded-circle border-0" id="sidebarToggle" aria-label="Ciutkan menu"></button></div>
</ul>
<div id="content-wrapper" class="d-flex flex-column">
<div id="content">
