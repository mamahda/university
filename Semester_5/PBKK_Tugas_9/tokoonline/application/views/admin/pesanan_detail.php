<?php $alur = $this->config->item('alur_status'); ?>
<div class="d-sm-flex align-items-center justify-content-between mb-4">
	<h1 class="h3 mb-2 mb-sm-0 text-gray-800">Pesanan <?= $p['kode'] ?> <?= badge_status($p['status']) ?></h1>
	<a href="<?= site_url('admin/pesanan') ?>" class="btn btn-light btn-sm"><i class="fas fa-arrow-left"></i> Daftar pesanan</a>
</div>
<div class="row">
	<div class="col-lg-8 mb-4">
		<div class="card shadow h-100">
			<div class="card-header py-3"><h6 class="m-0 font-weight-bold text-warning">Barang</h6></div>
			<div class="table-responsive"><table class="table mb-0">
				<thead class="thead-light"><tr><th>Produk</th><th>Harga</th><th>Qty</th><th class="text-right">Jumlah</th></tr></thead>
				<?php foreach ($p['items'] as $it): ?>
				<tr><td><?= html_escape($it['nama']) ?></td><td class="text-nowrap"><?= rupiah($it['harga']) ?></td><td><?= $it['qty'] ?></td><td class="text-right text-nowrap"><?= rupiah($it['harga'] * $it['qty']) ?></td></tr>
				<?php endforeach; ?>
				<tr><td colspan="3" class="text-right">Subtotal</td><td class="text-right"><?= rupiah($p['subtotal']) ?></td></tr>
				<tr><td colspan="3" class="text-right">Ongkos kirim</td><td class="text-right"><?= $p['ongkir'] ? rupiah($p['ongkir']) : 'Gratis' ?></td></tr>
				<tr class="font-weight-bold"><td colspan="3" class="text-right">Total</td><td class="text-right"><?= rupiah($p['total']) ?></td></tr>
			</table></div>
		</div>
	</div>
	<div class="col-lg-4 mb-4">
		<div class="card shadow mb-4 border-left-warning">
			<div class="card-header py-3"><h6 class="m-0 font-weight-bold text-warning">Tindakan</h6></div>
			<div class="card-body">
				<?php if (isset($alur[$p['status']])): ?>
				<?= form_open('admin/pesanan/maju/'.$p['id']) ?>
					<input type="hidden" name="dari" value="<?= $p['status'] ?>">
					<button class="btn btn-warning btn-block mb-2"><i class="fas fa-arrow-right"></i> Tandai <b class="text-capitalize"><?= $alur[$p['status']] ?></b></button>
				<?= form_close() ?>
				<?php endif; ?>
				<?php if (in_array($p['status'], array('baru', 'dibayar'))): ?>
				<?= form_open('admin/pesanan/batal/'.$p['id'], array('onsubmit' => "return confirm('Batalkan pesanan dan kembalikan stok?')")) ?>
					<button class="btn btn-outline-danger btn-block"><i class="fas fa-times"></i> Batalkan pesanan</button>
				<?= form_close() ?>
				<?php endif; ?>
				<?php if ( ! isset($alur[$p['status']])): ?>
				<p class="text-muted small mb-0">Pesanan berstatus <b><?= $p['status'] ?></b>, tidak ada tindakan lanjutan.</p>
				<?php endif; ?>
			</div>
		</div>
		<div class="card shadow"><div class="card-body small">
			<h6 class="font-weight-bold">Pelanggan</h6>
			<?= html_escape($p['pelanggan']) ?> &middot; <?= html_escape($p['email']) ?>
			<h6 class="font-weight-bold mt-3">Pengiriman</h6>
			<b><?= html_escape($p['nama_penerima']) ?></b> &middot; <?= html_escape($p['telepon']) ?><br><?= nl2br(html_escape($p['alamat'])) ?>
			<h6 class="font-weight-bold mt-3">Pembayaran</h6>
			<?= $this->config->item('metode')[$p['metode']] ?> &middot; dibuat <?= date('d/m/Y H:i', strtotime($p['created_at'])) ?>
		</div></div>
	</div>
</div>
