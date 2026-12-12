<?php
$v = function ($f, $def = '') use ($k) { return set_value($f, $k ? ($f === 'jam_mulai' || $f === 'jam_selesai' ? jam($k[$f]) : $k[$f]) : $def); };
$cls = function ($f) { return form_error($f) ? ' is-invalid' : ''; };
$err = function ($f) { return form_error($f, '<div class="invalid-feedback">', '</div>'); };
?>
<h1 class="h3 mb-4 text-gray-800"><?= $judul ?></h1>
<?php if ($error): ?>
<div class="alert alert-danger" style="max-width: 760px"><i class="fas fa-exclamation-triangle"></i> <?= html_escape($error) ?></div>
<?php endif; ?>
<div class="card shadow mb-4" style="max-width: 760px">
	<div class="card-body">
		<?= form_open(uri_string(), array('novalidate' => 'novalidate')) ?>
			<div class="form-row">
				<div class="form-group col-md-8">
					<label for="mk_id">Mata kuliah</label>
					<select id="mk_id" name="mk_id" class="custom-select<?= $cls('mk_id') ?>">
						<option value="">-- Pilih --</option>
						<?php foreach ($mk as $m): ?><option value="<?= $m['id'] ?>"<?= $v('mk_id') == $m['id'] ? ' selected' : '' ?>><?= html_escape($m['kode'].' - '.$m['nama'].' ('.$m['sks'].' SKS)') ?></option><?php endforeach; ?>
					</select><?= $err('mk_id') ?>
				</div>
				<div class="form-group col-md-4">
					<label for="nama_kelas">Kelas</label>
					<input id="nama_kelas" name="nama_kelas" class="form-control<?= $cls('nama_kelas') ?>" value="<?= $v('nama_kelas', 'A') ?>"><?= $err('nama_kelas') ?>
				</div>
			</div>
			<div class="form-row">
				<div class="form-group col-md-8">
					<label for="dosen_id">Dosen pengampu</label>
					<select id="dosen_id" name="dosen_id" class="custom-select<?= $cls('dosen_id') ?>">
						<option value="">-- Pilih --</option>
						<?php foreach ($dosen as $d): ?><option value="<?= $d['id'] ?>"<?= $v('dosen_id') == $d['id'] ? ' selected' : '' ?>><?= html_escape($d['nama']) ?></option><?php endforeach; ?>
					</select><?= $err('dosen_id') ?>
				</div>
				<div class="form-group col-md-4">
					<label for="periode">Periode</label>
					<input id="periode" name="periode" class="form-control<?= $cls('periode') ?>" value="<?= $v('periode', $this->config->item('periode_aktif')) ?>"><?= $err('periode') ?>
				</div>
			</div>
			<div class="form-row">
				<div class="form-group col-6 col-md-3">
					<label for="hari">Hari</label>
					<select id="hari" name="hari" class="custom-select<?= $cls('hari') ?>">
						<?php foreach ($hari as $h): ?><option<?= $v('hari') === $h ? ' selected' : '' ?>><?= $h ?></option><?php endforeach; ?>
					</select><?= $err('hari') ?>
				</div>
				<div class="form-group col-6 col-md-3">
					<label for="jam_mulai">Mulai</label>
					<input type="time" id="jam_mulai" name="jam_mulai" class="form-control<?= $cls('jam_mulai') ?>" value="<?= $v('jam_mulai') ?>"><?= $err('jam_mulai') ?>
				</div>
				<div class="form-group col-6 col-md-3">
					<label for="jam_selesai">Selesai</label>
					<input type="time" id="jam_selesai" name="jam_selesai" class="form-control<?= $cls('jam_selesai') ?>" value="<?= $v('jam_selesai') ?>"><?= $err('jam_selesai') ?>
				</div>
				<div class="form-group col-6 col-md-3">
					<label for="ruang">Ruang</label>
					<input id="ruang" name="ruang" class="form-control<?= $cls('ruang') ?>" value="<?= $v('ruang') ?>"><?= $err('ruang') ?>
				</div>
			</div>
			<div class="form-group" style="max-width: 180px">
				<label for="kuota">Kuota</label>
				<input type="number" id="kuota" name="kuota" class="form-control<?= $cls('kuota') ?>" value="<?= $v('kuota', 40) ?>"><?= $err('kuota') ?>
			</div>
			<button class="btn btn-success"><i class="fas fa-save"></i> Simpan</button>
			<a href="<?= site_url('kelas') ?>" class="btn btn-light">Batal</a>
		<?= form_close() ?>
	</div>
</div>
