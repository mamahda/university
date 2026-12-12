<h1 class="h3 mb-4 text-gray-800">Input Nilai</h1>
<div class="card shadow mb-4">
	<div class="table-responsive">
		<table class="table table-hover mb-0">
			<thead class="thead-light"><tr><th>Periode</th><th>Mata kuliah</th><th>Kelas</th><th>Jadwal</th><th>Peserta</th><th>Sudah dinilai</th><th></th></tr></thead>
			<tbody>
			<?php foreach ($kelas as $k): ?>
			<tr>
				<td class="text-nowrap"><?= html_escape($k['periode']) ?></td>
				<td><b><?= html_escape($k['kode']) ?></b> <?= html_escape($k['mk_nama']) ?></td>
				<td><?= html_escape($k['nama_kelas']) ?></td>
				<td class="text-nowrap"><?= $k['hari'] ?>, <?= jam($k['jam_mulai']) ?>-<?= jam($k['jam_selesai']) ?></td>
				<td><?= $k['terisi'] ?></td>
				<td><span class="badge badge-<?= $k['terisi'] && $k['dinilai'] == $k['terisi'] ? 'success' : 'warning' ?>"><?= $k['dinilai'] ?>/<?= $k['terisi'] ?></span></td>
				<td class="text-right"><a class="btn btn-success btn-sm" href="<?= site_url('nilai/kelas/'.$k['id']) ?>"><i class="fas fa-pen"></i> Nilai</a></td>
			</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
