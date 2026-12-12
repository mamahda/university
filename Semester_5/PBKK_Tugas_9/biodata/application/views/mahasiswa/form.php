<?php
$v = function ($f) use ($m) { return set_value($f, $m ? $m[$f] : ''); };
$cls = function ($f) { return form_error($f) ? ' is-invalid' : ''; };
$err = function ($f) { return form_error($f, '<div class="invalid-feedback">', '</div>'); };
?>
<h1 class="h3 mb-4 text-gray-800"><?= $judul ?></h1>
<div class="card shadow mb-4" style="max-width: 720px">
	<div class="card-body">
		<?= form_open_multipart($m ? 'mahasiswa/ubah/'.$m['id'] : 'mahasiswa/tambah', array('novalidate' => 'novalidate')) ?>
			<div class="form-row">
				<div class="form-group col-md-4">
					<label for="nrp">NRP <span class="text-danger">*</span></label>
					<input id="nrp" name="nrp" class="form-control<?= $cls('nrp') ?>" value="<?= $v('nrp') ?>">
					<?= $err('nrp') ?>
				</div>
				<div class="form-group col-md-8">
					<label for="nama">Nama <span class="text-danger">*</span></label>
					<input id="nama" name="nama" class="form-control<?= $cls('nama') ?>" value="<?= $v('nama') ?>">
					<?= $err('nama') ?>
				</div>
			</div>
			<div class="form-row">
				<div class="form-group col-md-6">
					<label for="jurusan">Jurusan <span class="text-danger">*</span></label>
					<select id="jurusan" name="jurusan" class="custom-select<?= $cls('jurusan') ?>">
						<option value="">-- Pilih jurusan --</option>
						<?php foreach ($jurusan as $j): ?>
						<option<?= $v('jurusan') === $j ? ' selected' : '' ?>><?= $j ?></option>
						<?php endforeach; ?>
					</select>
					<?= $err('jurusan') ?>
				</div>
				<div class="form-group col-md-6">
					<label for="email">Email</label>
					<input id="email" name="email" class="form-control<?= $cls('email') ?>" value="<?= $v('email') ?>" placeholder="opsional">
					<?= $err('email') ?>
				</div>
			</div>
			<div class="form-group">
				<label for="foto">Foto <small class="text-muted">(JPG/PNG, maks. 2 MB)</small></label>
				<?php if ($m && $m['foto']): ?>
				<div class="mb-2"><img class="foto-kecil" style="width:64px;height:64px" src="<?= base_url('uploads/foto/'.$m['foto']) ?>" alt="Foto sekarang"> <small class="text-muted">Foto sekarang, unggah baru untuk mengganti.</small></div>
				<?php endif; ?>
				<div class="custom-file">
					<input type="file" id="foto" name="foto" class="custom-file-input<?= $upload_error ? ' is-invalid' : '' ?>" accept=".jpg,.jpeg,.png">
					<label class="custom-file-label" for="foto">Pilih file...</label>
					<?php if ($upload_error): ?><div class="invalid-feedback"><?= html_escape($upload_error) ?></div><?php endif; ?>
				</div>
			</div>
			<button class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
			<a href="<?= site_url('mahasiswa') ?>" class="btn btn-light">Batal</a>
		<?= form_close() ?>
	</div>
</div>
<script>
document.getElementById('foto').addEventListener('change', function () {
	this.nextElementSibling.textContent = this.files.length ? this.files[0].name : 'Pilih file...';
});
</script>
