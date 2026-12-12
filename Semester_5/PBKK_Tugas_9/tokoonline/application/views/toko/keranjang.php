<h1 class="h3 font-weight-bold mb-4">Keranjang</h1>
<?php if ( ! $r['items']): ?>
<div class="card"><div class="card-body text-center py-5">
	<i class="fas fa-shopping-basket fa-3x text-muted mb-3"></i>
	<p class="text-muted">Keranjang masih kosong.</p>
	<a class="btn btn-brand" href="<?= site_url('katalog') ?>">Mulai belanja</a>
</div></div>
<?php else: ?>
<div class="row">
	<div class="col-lg-8 mb-4">
		<?= form_open('keranjang/ubah', array('id' => 'form-qty')) ?><?= form_close() ?>
		<div class="card">
			<ul class="list-group list-group-flush">
				<?php foreach ($r['items'] as $it): ?>
				<li class="list-group-item">
					<div class="d-flex align-items-center">
						<div style="width:72px;flex:none" class="rounded overflow-hidden mr-3"><?= gambar_produk($it, 72) ?></div>
						<div class="flex-grow-1">
							<a class="font-weight-bold text-reset" href="<?= site_url('produk/'.$it['id']) ?>"><?= html_escape($it['nama']) ?></a>
							<div class="small text-muted"><?= rupiah($it['harga']) ?> &middot; stok <?= $it['stok'] ?></div>
							<div class="d-flex align-items-center mt-2">
								<input form="form-qty" type="number" name="qty[<?= $it['id'] ?>]" value="<?= $it['qty'] ?>" min="1" max="<?= $it['stok'] ?>" class="form-control form-control-sm mr-2" style="width:80px" aria-label="Jumlah <?= html_escape($it['nama']) ?>">
								<?= form_open('keranjang/hapus/'.$it['id'], array('class' => 'd-inline')) ?><button class="btn btn-link btn-sm text-danger" aria-label="Hapus"><i class="fas fa-trash"></i></button><?= form_close() ?>
							</div>
						</div>
						<div class="font-weight-bold text-right"><?= rupiah($it['total']) ?></div>
					</div>
				</li>
				<?php endforeach; ?>
			</ul>
			<div class="card-footer bg-white text-right"><button form="form-qty" class="btn btn-outline-secondary btn-sm"><i class="fas fa-sync"></i> Perbarui jumlah</button></div>
		</div>
	</div>
	<div class="col-lg-4">
		<div class="card"><div class="card-body">
			<h2 class="h6 font-weight-bold">Ringkasan</h2>
			<div class="d-flex justify-content-between"><span>Subtotal</span><span><?= rupiah($r['subtotal']) ?></span></div>
			<div class="d-flex justify-content-between"><span>Ongkos kirim</span><span><?= $r['ongkir'] ? rupiah($r['ongkir']) : '<span class="text-success font-weight-bold">Gratis</span>' ?></span></div>
			<?php if ($r['ongkir']): ?><div class="small text-muted mt-1">Tambah <?= rupiah($this->config->item('gratis_min') - $r['subtotal']) ?> lagi untuk gratis ongkir.</div><?php endif; ?>
			<hr>
			<div class="d-flex justify-content-between h5 font-weight-bold"><span>Total</span><span><?= rupiah($r['total']) ?></span></div>
			<a href="<?= site_url('checkout') ?>" class="btn btn-brand btn-block mt-3">Checkout</a>
		</div></div>
	</div>
</div>
<?php endif; ?>
