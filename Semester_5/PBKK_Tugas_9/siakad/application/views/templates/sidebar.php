<?php
$menu = array(
	'admin' => array(
		'Data master' => array(
			'mahasiswa'  => array('fa-user-graduate', 'Mahasiswa'),
			'dosen'      => array('fa-chalkboard-teacher', 'Dosen'),
			'matakuliah' => array('fa-book', 'Mata Kuliah'),
		),
		'Perkuliahan' => array('kelas' => array('fa-calendar-alt', 'Kelas & Jadwal')),
	),
	'mahasiswa' => array(
		'Akademik' => array(
			'krs'    => array('fa-clipboard-list', 'KRS'),
			'jadwal' => array('fa-calendar-week', 'Jadwal Kuliah'),
			'khs'    => array('fa-graduation-cap', 'KHS'),
		),
	),
	'dosen' => array(
		'Mengajar' => array(
			'jadwal' => array('fa-calendar-week', 'Jadwal Mengajar'),
			'nilai'  => array('fa-pen', 'Input Nilai'),
		),
	),
);
?>
<ul class="navbar-nav bg-gradient-success sidebar sidebar-dark accordion" id="accordionSidebar">
	<a class="sidebar-brand d-flex align-items-center justify-content-center" href="<?= site_url('dashboard') ?>">
		<div class="sidebar-brand-icon"><i class="fas fa-university"></i></div>
		<div class="sidebar-brand-text mx-3">SIAKAD</div>
	</a>
	<hr class="sidebar-divider my-0">
	<li class="nav-item<?= $aktif === 'dashboard' ? ' active' : '' ?>">
		<a class="nav-link" href="<?= site_url('dashboard') ?>"><i class="fas fa-fw fa-tachometer-alt"></i> <span>Dashboard</span></a>
	</li>
	<?php foreach ($menu[$user['role']] as $grup => $items): ?>
	<hr class="sidebar-divider">
	<div class="sidebar-heading"><?= $grup ?></div>
	<?php foreach ($items as $url => $m): ?>
	<li class="nav-item<?= $aktif === $url ? ' active' : '' ?>">
		<a class="nav-link" href="<?= site_url($url) ?>"><i class="fas fa-fw <?= $m[0] ?>"></i> <span><?= $m[1] ?></span></a>
	</li>
	<?php endforeach; ?>
	<?php endforeach; ?>
	<hr class="sidebar-divider">
	<li class="nav-item">
		<a class="nav-link" href="<?= site_url('auth/logout') ?>"><i class="fas fa-fw fa-sign-out-alt"></i> <span>Keluar</span></a>
	</li>
	<hr class="sidebar-divider d-none d-md-block">
	<div class="text-center d-none d-md-inline"><button class="rounded-circle border-0" id="sidebarToggle" aria-label="Ciutkan menu"></button></div>
</ul>
<div id="content-wrapper" class="d-flex flex-column">
<div id="content">
