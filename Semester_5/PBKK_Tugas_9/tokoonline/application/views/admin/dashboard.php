<h1 class="h3 mb-4 text-gray-800">Dashboard Penjualan</h1>
<div class="row">
	<?php foreach (array(
		array('success', 'Omzet (dibayar s.d. selesai)', rupiah($omzet), 'fa-coins'),
		array('primary', 'Pesanan perlu diproses', $per_status['baru'] + $per_status['dibayar'], 'fa-receipt'),
		array('warning', 'Stok menipis', count($menipis), 'fa-exclamation-triangle'),
		array('info', 'Pelanggan', $pelanggan, 'fa-users'),
	) as $c): ?>
	<div class="col-xl-3 col-md-6 mb-4">
		<div class="card border-left-<?= $c[0] ?> shadow h-100 py-2"><div class="card-body">
			<div class="row no-gutters align-items-center">
				<div class="col mr-2">
					<div class="text-xs font-weight-bold text-<?= $c[0] ?> text-uppercase mb-1"><?= $c[1] ?></div>
					<div class="h5 mb-0 font-weight-bold text-gray-800"><?= $c[2] ?></div>
				</div>
				<div class="col-auto"><i class="fas <?= $c[3] ?> fa-2x text-gray-300"></i></div>
			</div>
		</div></div>
	</div>
	<?php endforeach; ?>
</div>
<div class="row">
	<div class="col-lg-4 mb-4">
		<div class="card shadow h-100">
			<div class="card-header py-3"><h6 class="m-0 font-weight-bold text-warning">Pesanan per status</h6></div>
			<ul class="list-group list-group-flush">
				<?php foreach ($per_status as $s => $n): ?>
				<a class="list-group-item list-group-item-action d-flex justify-content-between" href="<?= site_url('admin/pesanan?status='.$s) ?>"><?= badge_status($s) ?><b><?= $n ?></b></a>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
	<div class="col-lg-4 mb-4">
		<div class="card shadow h-100">
			<div class="card-header py-3"><h6 class="m-0 font-weight-bold text-warning">Stok menipis (&le; <?= $this->config->item('stok_tipis') ?>)</h6></div>
			<ul class="list-group list-group-flush">
				<?php foreach ($menipis as $p): ?>
				<a class="list-group-item list-group-item-action d-flex justify-content-between" href="<?= site_url('admin/produk/ubah/'.$p['id']) ?>"><span><?= html_escape($p['nama']) ?></span><span class="badge badge-<?= $p['stok'] ? 'warning' : 'danger' ?> align-self-center"><?= $p['stok'] ?></span></a>
				<?php endforeach; ?>
				<?php if ( ! $menipis): ?><li class="list-group-item text-muted">Semua stok aman.</li><?php endif; ?>
			</ul>
		</div>
	</div>
	<div class="col-lg-4 mb-4">
		<div class="card shadow h-100">
			<div class="card-header py-3"><h6 class="m-0 font-weight-bold text-warning">Produk terlaris</h6></div>
			<ul class="list-group list-group-flush">
				<?php foreach ($terlaris as $i => $t): ?>
				<li class="list-group-item d-flex justify-content-between"><span><b><?= $i + 1 ?>.</b> <?= html_escape($t['nama']) ?></span><small class="text-muted text-right"><?= $t['terjual'] ?> terjual</small></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
</div>
<div class="card shadow mb-4">
	<div class="card-header py-3 d-flex justify-content-between"><h6 class="m-0 font-weight-bold text-warning">Pesanan terbaru</h6><a class="small" href="<?= site_url('admin/pesanan') ?>">Semua</a></div>
	<div class="table-responsive"><table class="table mb-0">
		<?php foreach ($terbaru as $p): ?>
		<tr><td><a href="<?= site_url('admin/pesanan/detail/'.$p['id']) ?>"><?= $p['kode'] ?></a></td><td><?= html_escape($p['pelanggan']) ?></td><td class="text-nowrap"><?= rupiah($p['total']) ?></td><td><?= badge_status($p['status']) ?></td></tr>
		<?php endforeach; ?>
	</table></div>
</div>
