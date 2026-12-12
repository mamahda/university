<?php
$v = function ($f, $def = '') use ($p) { return set_value($f, $p ? $p[$f] : $def); };
$cls = function ($f) { return form_error($f) ? ' is-invalid' : ''; };
$err = function ($f) { return form_error($f, '<div class="invalid-feedback">', '</div>'); };
?>
<h1 class="h3 mb-4 text-gray-800"><?= $judul ?></h1>
<div class="card shadow mb-4" style="max-width: 760px"><div class="card-body">
	<?= form_open_multipart(uri_string(), array('novalidate' => 'novalidate')) ?>
		<div class="form-row">
			<div class="form-group col-md-8">
				<label for="nama">Nama produk</label>
				<input id="nama" name="nama" class="form-control<?= $cls('nama') ?>" value="<?= $v('nama') ?>"><?= $err('nama') ?>
			</div>
			<div class="form-group col-md-4">
				<label for="kategori_id">Kategori</label>
				<select id="kategori_id" name="kategori_id" class="custom-select<?= $cls('kategori_id') ?>">
					<option value="">-- Pilih --</option>
					<?php foreach ($kategori as $k): ?><option value="<?= $k['id'] ?>"<?= $v('kategori_id') == $k['id'] ? ' selected' : '' ?>><?= html_escape($k['nama']) ?></option><?php endforeach; ?>
				</select><?= $err('kategori_id') ?>
			</div>
		</div>
		<div class="form-row">
			<div class="form-group col-6">
				<label for="harga">Harga (Rp)</label>
				<input type="number" id="harga" name="harga" class="form-control<?= $cls('harga') ?>" value="<?= $v('harga') ?>"><?= $err('harga') ?>
			</div>
			<div class="form-group col-6">
				<label for="stok">Stok</label>
				<input type="number" id="stok" name="stok" class="form-control<?= $cls('stok') ?>" value="<?= $v('stok', 0) ?>"><?= $err('stok') ?>
			</div>
		</div>
		<div class="form-group">
			<label for="deskripsi">Deskripsi</label>
			<textarea id="deskripsi" name="deskripsi" rows="3" class="form-control<?= $cls('deskripsi') ?>"><?= $v('deskripsi') ?></textarea><?= $err('deskripsi') ?>
		</div>
		<div class="form-group">
			<label for="foto">Foto <small class="text-muted">(JPG/PNG, maks. 2 MB)</small></label>
			<?php if ($p && $p['foto']): ?><div class="mb-2 rounded overflow-hidden" style="width:96px"><?= gambar_produk($p, 96) ?></div><?php endif; ?>
			<div class="custom-file">
				<input type="file" id="foto" name="foto" class="custom-file-input<?= $upload_error ? ' is-invalid' : '' ?>" accept=".jpg,.jpeg,.png">
				<label class="custom-file-label" for="foto">Pilih file...</label>
				<?php if ($upload_error): ?><div class="invalid-feedback"><?= html_escape($upload_error) ?></div><?php endif; ?>
			</div>
		</div>
		<div class="custom-control custom-switch mb-3">
			<input type="checkbox" class="custom-control-input" id="aktif" name="aktif" value="1"<?= ($this->input->method() === 'post' ? $this->input->post('aktif') : ( ! $p || $p['aktif'])) ? ' checked' : '' ?>>
			<label class="custom-control-label" for="aktif">Tampilkan di katalog</label>
		</div>
		<button class="btn btn-warning"><i class="fas fa-save"></i> Simpan</button>
		<a href="<?= site_url('admin/produk') ?>" class="btn btn-light">Batal</a>
	<?= form_close() ?>
</div></div>
<script>
document.getElementById('foto').addEventListener('change', function () {
	this.nextElementSibling.textContent = this.files.length ? this.files[0].name : 'Pilih file...';
});
</script>
