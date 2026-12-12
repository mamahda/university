<div class="container py-5">
	<h1 class="h2 font-weight-bold mb-4">Kontak</h1>
	<div class="row">
		<?php foreach (array(
			array('fa-envelope', 'Email', $p['email']),
			array('fab fa-github', 'GitHub', $p['github']),
			array('fa-university', 'Kampus', $p['kampus']),
			array('fa-map-marker-alt', 'Kota', $p['kota']),
		) as $k): ?>
		<div class="col-sm-6 col-lg-3 mb-4">
			<div class="card h-100"><div class="card-body">
				<i class="<?= strpos($k[0], 'fab') === 0 ? $k[0] : 'fas '.$k[0] ?> fa-2x text-primary mb-3"></i>
				<div class="small text-muted text-uppercase"><?= $k[1] ?></div>
				<div class="font-weight-bold text-break"><?= html_escape($k[2]) ?></div>
			</div></div>
		</div>
		<?php endforeach; ?>
	</div>
	<div class="row">
		<div class="col-md-6 mb-4">
			<div class="card h-100"><div class="card-body">
				<h2 class="h5 font-weight-bold">Kirim pesan</h2>
				<p class="text-muted small">Formulir contoh tata letak grid Bootstrap.</p>
				<div class="form-row">
					<div class="col-sm-6 form-group"><input class="form-control" placeholder="Nama"></div>
					<div class="col-sm-6 form-group"><input class="form-control" placeholder="Email"></div>
				</div>
				<div class="form-group"><textarea class="form-control" rows="3" placeholder="Pesan"></textarea></div>
				<a class="btn btn-primary" href="mailto:<?= html_escape($p['email']) ?>"><i class="fas fa-paper-plane"></i> Kirim lewat email</a>
			</div></div>
		</div>
		<div class="col-md-6 mb-4">
			<div class="card h-100"><div class="card-body">
				<h2 class="h5 font-weight-bold">Jam yang mudah dihubungi</h2>
				<table class="table table-sm mb-0">
					<tr><td>Senin - Jumat</td><td class="text-right">16.00 - 21.00</td></tr>
					<tr><td>Sabtu</td><td class="text-right">09.00 - 15.00</td></tr>
					<tr><td>Minggu</td><td class="text-right text-muted">Libur</td></tr>
				</table>
			</div></div>
		</div>
	</div>
</div>
