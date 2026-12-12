<div class="d-sm-flex align-items-center justify-content-between mb-4">
	<div>
		<h1 class="h3 mb-1 text-gray-800"><?= html_escape($k['mk_nama'].' '.$k['nama_kelas']) ?></h1>
		<div class="small text-muted"><?= html_escape($k['periode']) ?> &middot; <?= $k['hari'] ?>, <?= jam($k['jam_mulai']) ?>-<?= jam($k['jam_selesai']) ?> &middot; <?= $k['terisi'] ?> peserta</div>
	</div>
	<a href="<?= site_url('nilai') ?>" class="btn btn-light btn-sm mt-2 mt-sm-0"><i class="fas fa-arrow-left"></i> Daftar kelas</a>
</div>
<?php if ($errors): ?>
<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> <?= count($errors) ?> baris bermasalah. Tidak ada nilai yang disimpan.</div>
<?php endif; ?>
<div class="alert alert-light border small">Nilai akhir = 30% tugas + 30% UTS + 40% UAS. Huruf: A &ge; 85, B &ge; 70, C &ge; 55, D &ge; 40, selain itu E.</div>
<?= form_open('nilai/kelas/'.$k['id']) ?>
<div class="card shadow mb-4">
	<div class="table-responsive">
		<table class="table mb-0" id="tabel-nilai">
			<thead class="thead-light"><tr><th>NIM</th><th>Nama</th><th style="width:110px">Tugas</th><th style="width:110px">UTS</th><th style="width:110px">UAS</th><th>Akhir</th><th>Huruf</th></tr></thead>
			<tbody>
			<?php foreach ($peserta as $p):
				$val = function ($f) use ($p, $post) { return html_escape(isset($post[$p['id']][$f]) ? $post[$p['id']][$f] : $p[$f]); };
				$err = isset($errors[$p['id']]); ?>
			<tr class="baris<?= $err ? ' table-danger' : '' ?>">
				<td><?= html_escape($p['nim']) ?></td>
				<td><?= html_escape($p['nama']) ?><?php if ($err): ?><div class="small text-danger"><?= $errors[$p['id']] ?></div><?php endif; ?></td>
				<?php foreach (array('tugas', 'uts', 'uas') as $f): ?>
				<td><input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm <?= $f ?>" name="nilai[<?= $p['id'] ?>][<?= $f ?>]" value="<?= $val($f) ?>" aria-label="<?= $f ?> <?= html_escape($p['nama']) ?>"></td>
				<?php endforeach; ?>
				<td class="akhir font-weight-bold">-</td>
				<td class="huruf">-</td>
			</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
<button class="btn btn-success"><i class="fas fa-save"></i> Simpan semua nilai</button>
<?= form_close() ?>
<script>
// Sama dengan nilai_akhir() dan huruf_mutu() di siakad_helper.php; server tetap menghitung ulang.
document.addEventListener('DOMContentLoaded', function () {
	function hitung(tr) {
		var v = ['tugas', 'uts', 'uas'].map(function (c) { return tr.querySelector('.' + c).value; });
		var a = tr.querySelector('.akhir'), h = tr.querySelector('.huruf');
		if (v.some(function (x) { return x === ''; })) { a.textContent = '-'; h.innerHTML = '-'; return; }
		var n = Math.round((0.3 * v[0] + 0.3 * v[1] + 0.4 * v[2]) * 100) / 100;
		var hr = n >= 85 ? 'A' : n >= 70 ? 'B' : n >= 55 ? 'C' : n >= 40 ? 'D' : 'E';
		a.textContent = n.toFixed(2);
		h.innerHTML = '<span class="badge badge-' + (hr <= 'B' ? 'success' : hr <= 'C' ? 'warning' : 'danger') + '">' + hr + '</span>';
	}
	document.querySelectorAll('#tabel-nilai .baris').forEach(function (tr) {
		hitung(tr);
		tr.addEventListener('input', function () { hitung(tr); });
	});
});
</script>
