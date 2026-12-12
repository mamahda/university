<div class="d-sm-flex align-items-center justify-content-between mb-4">
	<h1 class="h3 mb-2 mb-sm-0 text-gray-800">Data Mahasiswa</h1>
	<a href="<?= site_url('mahasiswa/tambah') ?>" class="btn btn-primary btn-sm shadow-sm"><i class="fas fa-plus fa-sm"></i> Tambah</a>
</div>
<div class="card shadow mb-4">
	<div class="card-header py-3">
		<input id="cari" type="search" class="form-control" placeholder="Cari NRP, nama, jurusan, atau email..." aria-label="Cari">
	</div>
	<div class="card-body p-0">
		<div class="table-responsive">
			<table class="table table-hover mb-0" id="tabel">
				<thead class="thead-light"><tr><th>Foto</th><th>NRP</th><th>Nama</th><th>Jurusan</th><th>Email</th><th class="text-right">Aksi</th></tr></thead>
				<tbody>
				<?php foreach ($rows as $m): ?>
				<tr>
					<td><?php if ($m['foto']): ?><img class="foto-kecil" src="<?= base_url('uploads/foto/'.$m['foto']) ?>" alt="Foto <?= html_escape($m['nama']) ?>"><?php else: ?><span class="foto-kosong"><?= strtoupper(substr($m['nama'], 0, 1)) ?></span><?php endif; ?></td>
					<td><?= html_escape($m['nrp']) ?></td>
					<td><?= html_escape($m['nama']) ?></td>
					<td><?= html_escape($m['jurusan']) ?></td>
					<td><?= html_escape($m['email'] ?: '-') ?></td>
					<td class="text-right text-nowrap">
						<a href="<?= site_url('mahasiswa/ubah/'.$m['id']) ?>" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Ubah</a>
						<?php if ($user['role'] === 'admin'): ?>
						<button class="btn btn-danger btn-sm" data-toggle="modal" data-target="#hapusModal" data-url="<?= site_url('mahasiswa/hapus/'.$m['id']) ?>" data-nama="<?= html_escape($m['nama']) ?>"><i class="fas fa-trash"></i> Hapus</button>
						<?php endif; ?>
					</td>
				</tr>
				<?php endforeach; ?>
				<tr id="kosong" class="d-none"><td colspan="6" class="text-center text-muted py-4">Tidak ada data yang cocok.</td></tr>
				</tbody>
			</table>
		</div>
	</div>
</div>

<div class="modal fade" id="hapusModal" tabindex="-1" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered"><div class="modal-content">
		<div class="modal-header"><h5 class="modal-title">Hapus data?</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
		<div class="modal-body">Data <b id="hapusNama"></b> beserta fotonya akan dihapus permanen.</div>
		<div class="modal-footer">
			<button class="btn btn-secondary" data-dismiss="modal">Batal</button>
			<a id="hapusYa" class="btn btn-danger" href="#">Ya, hapus</a>
		</div>
	</div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
	var cari = document.getElementById('cari');
	var rows = document.querySelectorAll('#tabel tbody tr:not(#kosong)');
	cari.addEventListener('input', function () {
		var q = cari.value.toLowerCase(), n = 0;
		rows.forEach(function (r) { var ok = r.textContent.toLowerCase().indexOf(q) > -1; r.style.display = ok ? '' : 'none'; n += ok; });
		document.getElementById('kosong').classList.toggle('d-none', n > 0);
	});
	$('#hapusModal').on('show.bs.modal', function (e) {
		var b = $(e.relatedTarget);
		$('#hapusNama').text(b.data('nama'));
		$('#hapusYa').attr('href', b.data('url'));
	});
});
</script>
