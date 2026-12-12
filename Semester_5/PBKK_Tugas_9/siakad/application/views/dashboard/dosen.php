<h1 class="h3 mb-4 text-gray-800">Halo, <?= html_escape($user['nama']) ?></h1>
<?php $this->load->view('templates/kartu', array('kartu' => array(
	array('success', 'Kelas diampu', count($kelas), 'fa-chalkboard'),
	array('primary', 'Total peserta', $peserta, 'fa-users'),
	array('warning', 'Belum dinilai', $belum, 'fa-pen'),
	array('info', 'Periode', $periode, 'fa-calendar'),
))); ?>
<div class="card shadow mb-4">
	<div class="card-header py-3"><h6 class="m-0 font-weight-bold text-success">Kelas yang diampu</h6></div>
	<ul class="list-group list-group-flush">
		<?php foreach ($kelas as $k): ?>
		<li class="list-group-item d-flex justify-content-between align-items-center">
			<span><b><?= html_escape($k['mk_nama'].' '.$k['nama_kelas']) ?></b><br><small class="text-muted"><?= $k['hari'] ?>, <?= jam($k['jam_mulai']) ?>-<?= jam($k['jam_selesai']) ?> &middot; <?= html_escape($k['ruang']) ?> &middot; <?= $k['terisi'] ?> peserta</small></span>
			<a class="btn btn-success btn-sm" href="<?= site_url('nilai/kelas/'.$k['id']) ?>">Nilai</a>
		</li>
		<?php endforeach; ?>
	</ul>
</div>
