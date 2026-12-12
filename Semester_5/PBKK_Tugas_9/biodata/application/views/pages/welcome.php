<?php $inisial = implode('', array_map(function ($k) { return $k[0]; }, array_slice(explode(' ', $p['nama']), 0, 2))); ?>
<section class="hero">
	<div class="container">
		<div class="row align-items-center">
			<div class="col-md-3 d-flex justify-content-center mb-4 mb-md-0">
				<div class="monogram"><?= $inisial ?></div>
			</div>
			<div class="col-md-9 text-center text-md-left">
				<p class="mb-1 text-white-50">Selamat datang di halaman biodata</p>
				<h1 class="display-4 font-weight-bold">Halo, saya <?= html_escape($p['panggilan']) ?>!</h1>
				<p class="lead mb-4"><?= html_escape($p['bio']) ?></p>
				<a href="<?= site_url('about') ?>" class="btn btn-light text-primary font-weight-bold mr-2 mb-2">Tentang saya</a>
				<a href="<?= site_url('auth') ?>" class="btn btn-outline-light font-weight-bold mb-2"><i class="fas fa-sign-in-alt"></i> Masuk</a>
			</div>
		</div>
	</div>
</section>
<section class="container fakta">
	<div class="row">
		<?php foreach (array(
			array('fa-user-graduate', 'NRP', $p['nrp']),
			array('fa-laptop-code', 'Program studi', $p['prodi']),
			array('fa-chalkboard', 'Kelas', $p['kelas']),
			array('fa-map-marker-alt', 'Kota', $p['kota']),
		) as $f): ?>
		<div class="col-6 col-lg-3 mb-3">
			<div class="card h-100"><div class="card-body text-center">
				<i class="fas <?= $f[0] ?> mb-2"></i>
				<div class="small text-muted text-uppercase"><?= $f[1] ?></div>
				<div class="font-weight-bold"><?= html_escape($f[2]) ?></div>
			</div></div>
		</div>
		<?php endforeach; ?>
	</div>
</section>
