<h1 class="h3 mb-4 text-gray-800"><?= $judul ?></h1>
<div class="card shadow mb-4" style="max-width: 640px">
	<div class="card-body">
		<?= form_open(uri_string(), array('novalidate' => 'novalidate')) ?>
			<?php foreach ($e['fields'] as $f => $d):
				$nilai = set_value($f, $row ? $row[$f] : '');
				$cls = form_error($f) ? ' is-invalid' : ''; ?>
			<div class="form-group">
				<label for="<?= $f ?>"><?= $d[0] ?><?= strpos($d[1], 'required') !== FALSE ? ' <span class="text-danger">*</span>' : '' ?></label>
				<?php if (isset($d[2])): ?>
				<select id="<?= $f ?>" name="<?= $f ?>" class="custom-select<?= $cls ?>">
					<option value="">-- Pilih --</option>
					<?php foreach ($d[2] as $o): ?><option<?= $nilai === $o ? ' selected' : '' ?>><?= html_escape($o) ?></option><?php endforeach; ?>
				</select>
				<?php else: ?>
				<input id="<?= $f ?>" name="<?= $f ?>" class="form-control<?= $cls ?>" value="<?= $nilai ?>">
				<?php endif; ?>
				<?= form_error($f, '<div class="invalid-feedback">', '</div>') ?>
			</div>
			<?php endforeach; ?>
			<?php if ($e['akun'] && ! $row): ?>
			<p class="small text-muted"><i class="fas fa-info-circle"></i> Akun login dibuat otomatis dengan username dan password awal = <?= strtoupper($e['kunci']) ?>.</p>
			<?php endif; ?>
			<button class="btn btn-success"><i class="fas fa-save"></i> Simpan</button>
			<a href="<?= site_url($e['slug']) ?>" class="btn btn-light">Batal</a>
		<?= form_close() ?>
	</div>
</div>
