<div class="d-sm-flex align-items-center justify-content-between mb-4">
	<h1 class="h3 mb-2 mb-sm-0 text-gray-800">Kartu Rencana Studi</h1>
	<span class="badge badge-success p-2">Periode <?= html_escape($this->config->item('periode_aktif')) ?></span>
</div>

<div class="card shadow mb-4">
	<div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center">
		<h6 class="m-0 font-weight-bold text-success">KRS saya</h6>
		<span class="small font-weight-bold"><?= $sks ?> / <?= $maks ?> SKS</span>
	</div>
	<div class="px-3 pt-3"><div class="progress mb-3" style="height: 8px"><div class="progress-bar bg-success" style="width: <?= min(100, round($sks / $maks * 100)) ?>%"></div></div></div>
	<div class="table-responsive">
		<table class="table mb-0">
			<thead class="thead-light"><tr><th>Mata kuliah</th><th>SKS</th><th>Kelas</th><th>Jadwal</th><th>Dosen</th><th></th></tr></thead>
			<tbody>
			<?php foreach ($krs as $r): ?>
			<tr>
				<td><b><?= html_escape($r['kode']) ?></b> <?= html_escape($r['mk_nama']) ?></td>
				<td><?= $r['sks'] ?></td>
				<td><?= html_escape($r['nama_kelas']) ?></td>
				<td class="text-nowrap"><?= $r['hari'] ?>, <?= jam($r['jam_mulai']) ?>-<?= jam($r['jam_selesai']) ?> &middot; <?= html_escape($r['ruang']) ?></td>
				<td><?= html_escape($r['dosen_nama']) ?></td>
				<td class="text-right">
					<?php if ($r['huruf'] === NULL): ?>
					<?= form_open('krs/batal/'.$r['id'], array('onsubmit' => "return confirm('Batalkan mata kuliah ini?')")) ?>
						<button class="btn btn-outline-danger btn-sm"><i class="fas fa-times"></i> Batal</button>
					<?= form_close() ?>
					<?php endif; ?>
				</td>
			</tr>
			<?php endforeach; ?>
			<?php if ( ! $krs): ?><tr><td colspan="6" class="text-center text-muted py-4">KRS masih kosong. Pilih kelas di bawah.</td></tr><?php endif; ?>
			</tbody>
		</table>
	</div>
</div>

<div class="card shadow mb-4">
	<div class="card-header py-3"><h6 class="m-0 font-weight-bold text-success">Kelas tersedia</h6></div>
	<div class="table-responsive">
		<table class="table table-hover mb-0">
			<thead class="thead-light"><tr><th>Mata kuliah</th><th>SKS</th><th>Kelas</th><th>Jadwal</th><th>Dosen</th><th>Kuota</th><th></th></tr></thead>
			<tbody>
			<?php foreach ($tersedia as $k): $penuh = $k['terisi'] >= $k['kuota']; ?>
			<tr>
				<td><b><?= html_escape($k['kode']) ?></b> <?= html_escape($k['mk_nama']) ?></td>
				<td><?= $k['sks'] ?></td>
				<td><?= html_escape($k['nama_kelas']) ?></td>
				<td class="text-nowrap"><?= $k['hari'] ?>, <?= jam($k['jam_mulai']) ?>-<?= jam($k['jam_selesai']) ?> &middot; <?= html_escape($k['ruang']) ?></td>
				<td><?= html_escape($k['dosen_nama']) ?></td>
				<td><span class="badge badge-<?= $penuh ? 'danger' : 'light' ?>"><?= $k['terisi'] ?>/<?= $k['kuota'] ?></span></td>
				<td class="text-right">
					<?= form_open('krs/ambil/'.$k['id']) ?>
						<button class="btn btn-success btn-sm"><i class="fas fa-plus"></i> Ambil</button>
					<?= form_close() ?>
				</td>
			</tr>
			<?php endforeach; ?>
			<?php if ( ! $tersedia): ?><tr><td colspan="7" class="text-center text-muted py-4">Tidak ada kelas lain di periode ini.</td></tr><?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
