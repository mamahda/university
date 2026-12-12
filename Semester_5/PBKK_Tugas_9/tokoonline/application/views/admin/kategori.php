<h1 class="h3 mb-4 text-gray-800">Kategori</h1>
<div class="row">
	<div class="col-lg-7 mb-4">
		<div class="card shadow">
			<div class="table-responsive"><table class="table mb-0">
				<thead class="thead-light"><tr><th>Ikon</th><th>Nama</th><th>Slug</th><th>Produk</th><th class="text-right">Aksi</th></tr></thead>
				<tbody>
				<?php foreach ($rows as $k): ?>
				<tr>
					<td><i class="fas <?= html_escape($k['ikon']) ?> text-warning"></i></td>
					<td><?= html_escape($k['nama']) ?></td>
					<td class="small text-muted"><?= $k['slug'] ?></td>
					<td><?= $k['jml'] ?></td>
					<td class="text-right text-nowrap">
						<a class="btn btn-warning btn-sm" href="<?= site_url('admin/kategori/index/'.$k['id']) ?>" aria-label="Ubah"><i class="fas fa-edit"></i></a>
						<?= form_open('admin/kategori/hapus/'.$k['id'], array('class' => 'd-inline', 'onsubmit' => "return confirm('Hapus kategori?')")) ?><button class="btn btn-danger btn-sm" aria-label="Hapus"><i class="fas fa-trash"></i></button><?= form_close() ?>
					</td>
				</tr>
				<?php endforeach; ?>
				</tbody>
			</table></div>
		</div>
	</div>
	<div class="col-lg-5 mb-4">
		<div class="card shadow"><div class="card-body">
			<h2 class="h6 font-weight-bold"><?= $edit ? 'Ubah kategori' : 'Tambah kategori' ?></h2>
			<?= form_open($edit ? 'admin/kategori/index/'.$edit['id'] : 'admin/kategori') ?>
				<div class="form-group">
					<label for="nama">Nama</label>
					<input id="nama" name="nama" class="form-control<?= form_error('nama') ? ' is-invalid' : '' ?>" value="<?= set_value('nama', $edit['nama'] ?? '') ?>">
					<?= form_error('nama', '<div class="invalid-feedback">', '</div>') ?>
				</div>
				<div class="form-group">
					<label for="ikon">Ikon Font Awesome</label>
					<input id="ikon" name="ikon" class="form-control<?= form_error('ikon') ? ' is-invalid' : '' ?>" value="<?= set_value('ikon', $edit['ikon'] ?? 'fa-box') ?>" placeholder="fa-box">
					<?= form_error('ikon', '<div class="invalid-feedback">', '</div>') ?>
				</div>
				<button class="btn btn-warning"><i class="fas fa-save"></i> Simpan</button>
				<?php if ($edit): ?><a class="btn btn-light" href="<?= site_url('admin/kategori') ?>">Batal</a><?php endif; ?>
			<?= form_close() ?>
		</div></div>
	</div>
</div>
