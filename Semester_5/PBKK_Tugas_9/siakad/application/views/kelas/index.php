<div class="d-sm-flex align-items-center justify-content-between mb-4">
	<h1 class="h3 mb-2 mb-sm-0 text-gray-800">Kelas &amp; Jadwal</h1>
	<a href="<?= site_url('kelas/tambah') ?>" class="btn btn-success btn-sm shadow-sm"><i class="fas fa-plus fa-sm"></i> Buka Kelas</a>
</div>
<div class="card shadow mb-4">
	<div class="card-header py-3">
		<form class="form-inline" method="get">
			<label class="mr-2 small font-weight-bold" for="periode">Periode</label>
			<select id="periode" name="periode" class="custom-select custom-select-sm mr-2" onchange="this.form.submit()">
				<?php foreach ($daftar_periode as $p): ?><option<?= $p === $periode ? ' selected' : '' ?>><?= html_escape($p) ?></option><?php endforeach; ?>
			</select>
			<?php if ($periode === $this->config->item('periode_aktif')): ?><span class="badge badge-success">aktif</span><?php endif; ?>
		</form>
	</div>
	<div class="table-responsive">
		<table class="table table-hover mb-0">
			<thead class="thead-light"><tr><th>Mata kuliah</th><th>Kelas</th><th>Dosen</th><th>Jadwal</th><th>Ruang</th><th>Peserta</th><th class="text-right">Aksi</th></tr></thead>
			<tbody>
			<?php foreach ($rows as $k): ?>
			<tr>
				<td><b><?= html_escape($k['kode']) ?></b> <?= html_escape($k['mk_nama']) ?> <small class="text-muted">(<?= $k['sks'] ?> SKS)</small></td>
				<td><?= html_escape($k['nama_kelas']) ?></td>
				<td><?= html_escape($k['dosen_nama']) ?></td>
				<td class="text-nowrap"><?= $k['hari'] ?>, <?= jam($k['jam_mulai']) ?>-<?= jam($k['jam_selesai']) ?></td>
				<td><?= html_escape($k['ruang']) ?></td>
				<td><span class="badge badge-<?= $k['terisi'] >= $k['kuota'] ? 'danger' : 'light' ?>"><?= $k['terisi'] ?>/<?= $k['kuota'] ?></span></td>
				<td class="text-right text-nowrap">
					<a href="<?= site_url('kelas/ubah/'.$k['id']) ?>" class="btn btn-warning btn-sm" aria-label="Ubah"><i class="fas fa-edit"></i></a>
					<?= form_open('kelas/hapus/'.$k['id'], array('class' => 'd-inline', 'onsubmit' => "return confirm('Hapus kelas ini?')")) ?>
						<button class="btn btn-danger btn-sm" aria-label="Hapus"><i class="fas fa-trash"></i></button>
					<?= form_close() ?>
				</td>
			</tr>
			<?php endforeach; ?>
			<?php if ( ! $rows): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada kelas di periode ini.</td></tr><?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
