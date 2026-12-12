<h1 class="h3 mb-4 text-gray-800">Pelanggan</h1>
<div class="card shadow mb-4">
	<div class="table-responsive"><table class="table mb-0">
		<thead class="thead-light"><tr><th>Nama</th><th>Email</th><th>Telepon</th><th>Pesanan</th><th>Total belanja</th><th>Terdaftar</th></tr></thead>
		<?php foreach ($rows as $u): ?>
		<tr>
			<td><?= html_escape($u['nama']) ?></td>
			<td><?= html_escape($u['email']) ?></td>
			<td><?= html_escape($u['telepon'] ?: '-') ?></td>
			<td><?= $u['jml_pesanan'] ?></td>
			<td class="text-nowrap"><?= rupiah($u['belanja']) ?></td>
			<td class="small text-nowrap"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
		</tr>
		<?php endforeach; ?>
	</table></div>
</div>
