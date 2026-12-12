<div class="d-sm-flex align-items-center justify-content-between mb-4">
	<h1 class="h3 mb-2 mb-sm-0 text-gray-800">Produk</h1>
	<a href="<?= site_url('admin/produk/tambah') ?>" class="btn btn-warning btn-sm shadow-sm"><i class="fas fa-plus fa-sm"></i> Tambah Produk</a>
</div>
<div class="card shadow mb-4">
	<div class="card-header py-3"><input type="search" class="form-control cari-tabel" data-target="#tabel" placeholder="Cari produk..." aria-label="Cari produk"></div>
	<div class="table-responsive"><table class="table table-hover mb-0" id="tabel">
		<thead class="thead-light"><tr><th style="width:64px"></th><th>Nama</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
		<tbody>
		<?php foreach ($rows as $p): ?>
		<tr<?= $p['aktif'] ? '' : ' class="text-muted"' ?>>
			<td><div class="rounded overflow-hidden" style="width:48px"><?= gambar_produk($p, 48) ?></div></td>
			<td><?= html_escape($p['nama']) ?><?php if ($p['dipesan']): ?><div class="small text-muted">dipesan <?= $p['dipesan'] ?>&times;</div><?php endif; ?></td>
			<td><?= html_escape($p['kategori']) ?></td>
			<td class="text-nowrap"><?= rupiah($p['harga']) ?></td>
			<td><span class="badge badge-<?= $p['stok'] == 0 ? 'danger' : ($p['stok'] <= $this->config->item('stok_tipis') ? 'warning' : 'light') ?>"><?= $p['stok'] ?></span></td>
			<td><?= $p['aktif'] ? '<span class="badge badge-success">tampil</span>' : '<span class="badge badge-secondary">disembunyikan</span>' ?></td>
			<td class="text-right text-nowrap">
				<a class="btn btn-warning btn-sm" href="<?= site_url('admin/produk/ubah/'.$p['id']) ?>" aria-label="Ubah"><i class="fas fa-edit"></i></a>
				<?= form_open('admin/produk/tampil/'.$p['id'], array('class' => 'd-inline')) ?><button class="btn btn-secondary btn-sm" title="<?= $p['aktif'] ? 'Sembunyikan' : 'Tampilkan' ?>" aria-label="<?= $p['aktif'] ? 'Sembunyikan' : 'Tampilkan' ?>"><i class="fas fa-eye<?= $p['aktif'] ? '-slash' : '' ?>"></i></button><?= form_close() ?>
				<?= form_open('admin/produk/hapus/'.$p['id'], array('class' => 'd-inline', 'onsubmit' => "return confirm('Hapus produk?')")) ?><button class="btn btn-danger btn-sm" aria-label="Hapus"><i class="fas fa-trash"></i></button><?= form_close() ?>
			</td>
		</tr>
		<?php endforeach; ?>
		</tbody>
	</table></div>
</div>
