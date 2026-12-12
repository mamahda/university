<div class="d-sm-flex align-items-center justify-content-between mb-4">
	<h1 class="h3 mb-2 mb-sm-0 text-gray-800">Dashboard Admin</h1>
	<span class="badge badge-success p-2">Periode aktif <?= html_escape($periode) ?></span>
</div>
<?php $this->load->view('templates/kartu', array('kartu' => array(
	array('primary', 'Total mahasiswa', $total_mhs, 'fa-user-graduate'),
	array('success', 'Dosen', $total_dosen, 'fa-chalkboard-teacher'),
	array('info', 'Mata kuliah', $total_mk, 'fa-book'),
	array('warning', 'Kelas periode ini', $jml_kelas, 'fa-door-open'),
))); ?>
<div class="row">
	<div class="col-lg-5 mb-4">
		<div class="card shadow h-100">
			<div class="card-header py-3"><h6 class="m-0 font-weight-bold text-success">Mahasiswa per program studi</h6></div>
			<div class="card-body">
				<?php foreach ($per_prodi as $p): ?>
				<h4 class="small font-weight-bold"><?= html_escape($p['prodi']) ?> <span class="float-right"><?= $p['n'] ?></span></h4>
				<div class="progress mb-3"><div class="progress-bar bg-success" style="width: <?= round($p['n'] / max(1, $total_mhs) * 100) ?>%"></div></div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
	<div class="col-lg-7 mb-4">
		<div class="card shadow h-100">
			<div class="card-header py-3"><h6 class="m-0 font-weight-bold text-success">Kelas terpadat</h6></div>
			<div class="table-responsive">
				<table class="table mb-0">
					<thead class="thead-light"><tr><th>Mata kuliah</th><th>Dosen</th><th style="width:35%">Terisi</th></tr></thead>
					<tbody>
					<?php foreach ($terpadat as $k): $pct = round($k['terisi'] / $k['kuota'] * 100); ?>
					<tr>
						<td><?= html_escape($k['mk_nama'].' '.$k['nama_kelas']) ?></td>
						<td class="small"><?= html_escape($k['dosen_nama']) ?></td>
						<td><div class="small mb-1"><?= $k['terisi'] ?>/<?= $k['kuota'] ?></div><div class="progress" style="height:6px"><div class="progress-bar bg-<?= $pct >= 100 ? 'danger' : 'info' ?>" style="width: <?= $pct ?>%"></div></div></td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>
