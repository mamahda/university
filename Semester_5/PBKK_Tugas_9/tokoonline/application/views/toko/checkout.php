<h1 class="h3 font-weight-bold mb-4">Checkout</h1>
<?= form_open('checkout') ?>
<div class="row">
	<div class="col-lg-7 mb-4">
		<div class="card mb-4"><div class="card-body">
			<h2 class="h6 font-weight-bold mb-3"><i class="fas fa-map-marker-alt text-brand"></i> Data penerima</h2>
			<div class="form-row">
				<div class="form-group col-md-6">
					<label for="nama_penerima">Nama penerima</label>
					<input id="nama_penerima" name="nama_penerima" class="form-control<?= form_error('nama_penerima') ? ' is-invalid' : '' ?>" value="<?= set_value('nama_penerima', $profil['nama']) ?>">
					<?= form_error('nama_penerima', '<div class="invalid-feedback">', '</div>') ?>
				</div>
				<div class="form-group col-md-6">
					<label for="telepon">Telepon</label>
					<input id="telepon" name="telepon" class="form-control<?= form_error('telepon') ? ' is-invalid' : '' ?>" value="<?= set_value('telepon', $profil['telepon']) ?>">
					<?= form_error('telepon', '<div class="invalid-feedback">', '</div>') ?>
				</div>
			</div>
			<div class="form-group mb-0">
				<label for="alamat">Alamat lengkap</label>
				<textarea id="alamat" name="alamat" rows="3" class="form-control<?= form_error('alamat') ? ' is-invalid' : '' ?>"><?= set_value('alamat', $profil['alamat']) ?></textarea>
				<?= form_error('alamat', '<div class="invalid-feedback">', '</div>') ?>
			</div>
		</div></div>
		<div class="card"><div class="card-body">
			<h2 class="h6 font-weight-bold mb-3"><i class="fas fa-wallet text-brand"></i> Metode pembayaran</h2>
			<?php foreach ($metode as $k => $label): ?>
			<div class="custom-control custom-radio mb-2">
				<input type="radio" id="m_<?= $k ?>" name="metode" value="<?= $k ?>" class="custom-control-input" <?= set_radio('metode', $k, $k === 'transfer') ?>>
				<label class="custom-control-label" for="m_<?= $k ?>"><?= $label ?></label>
			</div>
			<?php endforeach; ?>
			<?= form_error('metode', '<div class="text-danger small">', '</div>') ?>
		</div></div>
	</div>
	<div class="col-lg-5">
		<div class="card"><div class="card-body">
			<h2 class="h6 font-weight-bold mb-3">Ringkasan pesanan</h2>
			<?php foreach ($r['items'] as $it): ?>
			<div class="d-flex justify-content-between small mb-2"><span><?= html_escape($it['nama']) ?> &times; <?= $it['qty'] ?></span><span><?= rupiah($it['total']) ?></span></div>
			<?php endforeach; ?>
			<hr>
			<div class="d-flex justify-content-between"><span>Subtotal</span><span><?= rupiah($r['subtotal']) ?></span></div>
			<div class="d-flex justify-content-between"><span>Ongkos kirim</span><span><?= $r['ongkir'] ? rupiah($r['ongkir']) : '<span class="text-success font-weight-bold">Gratis</span>' ?></span></div>
			<hr>
			<div class="d-flex justify-content-between h5 font-weight-bold"><span>Total</span><span><?= rupiah($r['total']) ?></span></div>
			<button class="btn btn-brand btn-block mt-3"><i class="fas fa-lock"></i> Buat pesanan</button>
		</div></div>
	</div>
</div>
<?= form_close() ?>
