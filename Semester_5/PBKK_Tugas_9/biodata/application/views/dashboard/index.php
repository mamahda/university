<h1 class="h3 mb-4 text-gray-800">Dashboard</h1>
<div class="row">
	<?php foreach (array(
		array('primary', 'Total mahasiswa', $total, 'fa-users'),
		array('success', 'Jumlah jurusan', $jml_jurusan, 'fa-layer-group'),
		array('info', 'Sudah ada foto', $dengan_foto, 'fa-camera'),
		array('warning', 'Peran Anda', ucfirst($user['role']), 'fa-user-shield'),
	) as $c): ?>
	<div class="col-xl-3 col-md-6 mb-4">
		<div class="card border-left-<?= $c[0] ?> shadow h-100 py-2"><div class="card-body">
			<div class="row no-gutters align-items-center">
				<div class="col mr-2">
					<div class="text-xs font-weight-bold text-<?= $c[0] ?> text-uppercase mb-1"><?= $c[1] ?></div>
					<div class="h5 mb-0 font-weight-bold text-gray-800"><?= $c[2] ?></div>
				</div>
				<div class="col-auto"><i class="fas <?= $c[3] ?> fa-2x text-gray-300"></i></div>
			</div>
		</div></div>
	</div>
	<?php endforeach; ?>
</div>
<div class="row">
	<div class="col-lg-6 mb-4">
		<div class="card shadow h-100">
			<div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Mahasiswa per jurusan</h6></div>
			<div class="card-body">
				<?php foreach ($per_jurusan as $j): $pct = $total ? round($j['jumlah'] / $total * 100) : 0; ?>
				<h4 class="small font-weight-bold"><?= html_escape($j['jurusan']) ?> <span class="float-right"><?= $j['jumlah'] ?> orang</span></h4>
				<div class="progress mb-3"><div class="progress-bar" style="width: <?= $pct ?>%"></div></div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
	<div class="col-lg-6 mb-4">
		<div class="card shadow h-100">
			<div class="card-header py-3 d-flex justify-content-between align-items-center">
				<h6 class="m-0 font-weight-bold text-primary">Mahasiswa terbaru</h6>
				<a href="<?= site_url('mahasiswa') ?>" class="small">Lihat semua</a>
			</div>
			<ul class="list-group list-group-flush">
				<?php foreach ($terbaru as $m): ?>
				<li class="list-group-item d-flex justify-content-between">
					<span><b><?= html_escape($m['nama']) ?></b><br><small class="text-muted"><?= html_escape($m['nrp']) ?></small></span>
					<small class="text-muted text-right"><?= html_escape($m['jurusan']) ?></small>
				</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
</div>
