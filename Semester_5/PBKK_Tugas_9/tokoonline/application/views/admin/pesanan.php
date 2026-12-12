<h1 class="h3 mb-4 text-gray-800">Pesanan</h1>
<ul class="nav nav-pills mb-3 flex-nowrap overflow-auto">
	<li class="nav-item"><a class="nav-link<?= ! $status ? ' active' : '' ?>" href="<?= site_url('admin/pesanan') ?>">Semua <span class="badge badge-light"><?= array_sum($per_status) ?></span></a></li>
	<?php foreach ($per_status as $s => $n): ?>
	<li class="nav-item"><a class="nav-link text-capitalize text-nowrap<?= $status === $s ? ' active' : '' ?>" href="<?= site_url('admin/pesanan?status='.$s) ?>"><?= $s ?> <span class="badge badge-light"><?= $n ?></span></a></li>
	<?php endforeach; ?>
</ul>
<div class="card shadow mb-4">
	<div class="table-responsive"><table class="table table-hover mb-0">
		<thead class="thead-light"><tr><th>Kode</th><th>Tanggal</th><th>Pelanggan</th><th>Barang</th><th>Total</th><th>Status</th><th></th></tr></thead>
		<tbody>
		<?php foreach ($rows as $p): ?>
		<tr>
			<td class="font-weight-bold"><?= $p['kode'] ?></td>
			<td class="text-nowrap small"><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></td>
			<td><?= html_escape($p['pelanggan']) ?></td>
			<td><?= $p['jml_barang'] ?></td>
			<td class="text-nowrap"><?= rupiah($p['total']) ?></td>
			<td><?= badge_status($p['status']) ?></td>
			<td class="text-right"><a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/pesanan/detail/'.$p['id']) ?>">Detail</a></td>
		</tr>
		<?php endforeach; ?>
		<?php if ( ! $rows): ?><tr><td colspan="7" class="text-center text-muted py-4">Tidak ada pesanan.</td></tr><?php endif; ?>
		</tbody>
	</table></div>
</div>
