<h1 class="h3 mb-4 text-gray-800">Halo, <?= html_escape($user['nama']) ?></h1>
<?php $this->load->view('templates/kartu', array('kartu' => array(
	array('success', 'IPK', number_format($ipk['ip'], 2), 'fa-star'),
	array('primary', 'SKS bernilai', $ipk['sks'], 'fa-book'),
	array('info', 'SKS periode ini', $sks.' / '.$this->config->item('maks_sks'), 'fa-clipboard-list'),
	array('warning', 'Kelas periode ini', count($krs), 'fa-door-open'),
))); ?>
<div class="card shadow mb-4">
	<div class="card-header py-3 d-flex justify-content-between align-items-center">
		<h6 class="m-0 font-weight-bold text-success">KRS <?= html_escape($periode) ?></h6>
		<a class="small" href="<?= site_url('krs') ?>">Kelola KRS</a>
	</div>
	<ul class="list-group list-group-flush">
		<?php foreach ($krs as $r): ?>
		<li class="list-group-item d-flex justify-content-between">
			<span><b><?= html_escape($r['mk_nama']) ?></b> <?= html_escape($r['nama_kelas']) ?><br><small class="text-muted"><?= html_escape($r['dosen_nama']) ?></small></span>
			<small class="text-muted text-right"><?= $r['hari'] ?><br><?= jam($r['jam_mulai']) ?>-<?= jam($r['jam_selesai']) ?></small>
		</li>
		<?php endforeach; ?>
		<?php if ( ! $krs): ?><li class="list-group-item text-muted">Belum mengisi KRS.</li><?php endif; ?>
	</ul>
</div>
