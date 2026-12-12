<h1 class="h3 mb-4 text-gray-800">Kartu Hasil Studi</h1>
<div class="row">
	<?php foreach (array(
		array('success', 'IPK', number_format($ipk['ip'], 2), 'fa-star'),
		array('primary', 'SKS bernilai', $ipk['sks'], 'fa-book'),
		array('info', 'Mahasiswa', $mhs['nim'].' - '.$mhs['nama'], 'fa-user-graduate'),
	) as $c): ?>
	<div class="col-md-4 mb-4">
		<div class="card border-left-<?= $c[0] ?> shadow h-100 py-2"><div class="card-body">
			<div class="row no-gutters align-items-center">
				<div class="col mr-2">
					<div class="text-xs font-weight-bold text-<?= $c[0] ?> text-uppercase mb-1"><?= $c[1] ?></div>
					<div class="h5 mb-0 font-weight-bold text-gray-800"><?= html_escape($c[2]) ?></div>
				</div>
				<div class="col-auto"><i class="fas <?= $c[3] ?> fa-2x text-gray-300"></i></div>
			</div>
		</div></div>
	</div>
	<?php endforeach; ?>
</div>

<?php foreach ($per_periode as $periode => $rows): $ips = hitung_ip($rows); ?>
<div class="card shadow mb-4">
	<div class="card-header py-3 d-flex flex-wrap justify-content-between">
		<h6 class="m-0 font-weight-bold text-success"><?= html_escape($periode) ?></h6>
		<span class="small font-weight-bold">IPS <?= number_format($ips['ip'], 2) ?> &middot; <?= $ips['sks'] ?> SKS bernilai</span>
	</div>
	<div class="table-responsive">
		<table class="table table-sm mb-0">
			<thead class="thead-light"><tr><th>Kode</th><th>Mata kuliah</th><th>SKS</th><th>Tugas</th><th>UTS</th><th>UAS</th><th>Akhir</th><th>Huruf</th></tr></thead>
			<tbody>
			<?php foreach ($rows as $r): ?>
			<tr>
				<td><?= html_escape($r['kode']) ?></td>
				<td><?= html_escape($r['mk_nama']) ?></td>
				<td><?= $r['sks'] ?></td>
				<td><?= $r['tugas'] ?? '-' ?></td>
				<td><?= $r['uts'] ?? '-' ?></td>
				<td><?= $r['uas'] ?? '-' ?></td>
				<td><?= $r['nilai_akhir'] ?? '-' ?></td>
				<td><?= $r['huruf'] ? '<span class="badge badge-'.($r['huruf'] <= 'B' ? 'success' : ($r['huruf'] <= 'C' ? 'warning' : 'danger')).'">'.$r['huruf'].'</span>' : '<span class="text-muted small">belum</span>' ?></td>
			</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
<?php endforeach; ?>
<?php if ( ! $per_periode): ?><div class="alert alert-info">Belum ada mata kuliah yang diambil.</div><?php endif; ?>
