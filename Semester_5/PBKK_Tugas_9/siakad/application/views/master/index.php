<div class="d-sm-flex align-items-center justify-content-between mb-4">
	<h1 class="h3 mb-2 mb-sm-0 text-gray-800"><?= $judul ?></h1>
	<a href="<?= site_url($e['slug'].'/tambah') ?>" class="btn btn-success btn-sm shadow-sm"><i class="fas fa-plus fa-sm"></i> Tambah <?= $e['judul'] ?></a>
</div>
<div class="card shadow mb-4">
	<div class="card-header py-3"><input type="search" class="form-control cari-tabel" data-target="#tabel" placeholder="Cari..." aria-label="Cari"></div>
	<div class="table-responsive">
		<table class="table table-hover mb-0" id="tabel">
			<thead class="thead-light"><tr>
				<?php foreach ($e['fields'] as $d): ?><th><?= $d[0] ?></th><?php endforeach; ?>
				<th class="text-right">Aksi</th>
			</tr></thead>
			<tbody>
			<?php foreach ($rows as $r): ?>
			<tr>
				<?php foreach ($e['fields'] as $f => $d): ?><td><?= html_escape($r[$f] ?? '-') ?></td><?php endforeach; ?>
				<td class="text-right text-nowrap">
					<a href="<?= site_url($e['slug'].'/ubah/'.$r['id']) ?>" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i></a>
					<?= form_open($e['slug'].'/hapus/'.$r['id'], array('class' => 'd-inline', 'onsubmit' => "return confirm('Hapus ".html_escape($r['nama'])."?')")) ?>
						<button class="btn btn-danger btn-sm" aria-label="Hapus"><i class="fas fa-trash"></i></button>
					<?= form_close() ?>
				</td>
			</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
