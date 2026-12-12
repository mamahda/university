<h1 class="h3 font-weight-bold mb-4">Pesanan Saya</h1>
<div class="card">
	<div class="table-responsive">
		<table class="table table-hover mb-0">
			<thead class="thead-light"><tr><th>Kode</th><th>Tanggal</th><th>Barang</th><th>Total</th><th>Status</th><th></th></tr></thead>
			<tbody>
			<?php foreach ($rows as $p): ?>
			<tr>
				<td class="font-weight-bold"><?= $p['kode'] ?></td>
				<td class="text-nowrap"><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></td>
				<td><?= $p['jml_barang'] ?></td>
				<td class="text-nowrap"><?= rupiah($p['total']) ?></td>
				<td><?= badge_status($p['status']) ?></td>
				<td class="text-right"><a class="btn btn-sm btn-outline-secondary" href="<?= site_url('pesanan/detail/'.$p['id']) ?>">Detail</a></td>
			</tr>
			<?php endforeach; ?>
			<?php if ( ! $rows): ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada pesanan.</td></tr><?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
