<?php
$langkah = array('baru' => 'fa-receipt', 'dibayar' => 'fa-wallet', 'dikirim' => 'fa-truck', 'selesai' => 'fa-check');
$urut = array_keys($langkah);
$posisi = array_search($p['status'], $urut);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
	<h1 class="h4 font-weight-bold mb-0">Pesanan <?= $p['kode'] ?></h1>
	<a href="<?= site_url('pesanan') ?>" class="btn btn-light btn-sm"><i class="fas fa-arrow-left"></i> Semua pesanan</a>
</div>
<div class="card mb-4"><div class="card-body">
	<?php if ($p['status'] === 'batal'): ?>
	<div class="text-center text-danger font-weight-bold py-2"><i class="fas fa-times-circle fa-2x d-block mb-2"></i> Pesanan dibatalkan</div>
	<?php else: ?>
	<div class="stepper">
		<?php foreach ($langkah as $s => $ikon): ?>
		<div class="step<?= array_search($s, $urut) <= $posisi ? ' done' : '' ?>"><div class="dot"><i class="fas <?= $ikon ?>"></i></div><span class="text-capitalize"><?= $s ?></span></div>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
</div></div>

<div class="row">
	<div class="col-lg-7 mb-4">
		<?php if ($p['status'] === 'baru' && $p['metode'] === 'transfer'): ?>
		<div class="alert alert-warning">
			<b>Menunggu pembayaran.</b> Transfer <b><?= rupiah($p['total']) ?></b> ke <?= $this->config->item('rekening') ?>
			dengan berita <b><?= $p['kode'] ?></b>. Admin akan mengubah status menjadi <i>dibayar</i> setelah dana diterima.
		</div>
		<?php elseif ($p['status'] === 'baru'): ?>
		<div class="alert alert-info">Pesanan COD sedang disiapkan. Siapkan uang pas <b><?= rupiah($p['total']) ?></b> saat barang tiba.</div>
		<?php endif; ?>
		<div class="card"><div class="card-body">
			<h2 class="h6 font-weight-bold mb-3">Barang</h2>
			<?php foreach ($p['items'] as $it): ?>
			<div class="d-flex justify-content-between mb-2"><span><?= html_escape($it['nama']) ?> <span class="text-muted">&times; <?= $it['qty'] ?> @ <?= rupiah($it['harga']) ?></span></span><span><?= rupiah($it['qty'] * $it['harga']) ?></span></div>
			<?php endforeach; ?>
			<hr>
			<div class="d-flex justify-content-between"><span>Subtotal</span><span><?= rupiah($p['subtotal']) ?></span></div>
			<div class="d-flex justify-content-between"><span>Ongkos kirim</span><span><?= $p['ongkir'] ? rupiah($p['ongkir']) : 'Gratis' ?></span></div>
			<div class="d-flex justify-content-between h5 font-weight-bold mt-2"><span>Total</span><span><?= rupiah($p['total']) ?></span></div>
		</div></div>
	</div>
	<div class="col-lg-5">
		<div class="card mb-3"><div class="card-body small">
			<h2 class="h6 font-weight-bold">Pengiriman</h2>
			<b><?= html_escape($p['nama_penerima']) ?></b> &middot; <?= html_escape($p['telepon']) ?><br>
			<?= nl2br(html_escape($p['alamat'])) ?>
			<hr>
			Metode: <?= $this->config->item('metode')[$p['metode']] ?><br>
			Status: <?= badge_status($p['status']) ?><br>
			Dibuat: <?= date('d/m/Y H:i', strtotime($p['created_at'])) ?>
		</div></div>
		<?php if ($p['status'] === 'baru'): ?>
		<?= form_open('pesanan/batal/'.$p['id'], array('onsubmit' => "return confirm('Batalkan pesanan ini?')")) ?>
			<button class="btn btn-outline-danger btn-block">Batalkan pesanan</button>
		<?= form_close() ?>
		<?php endif; ?>
	</div>
</div>
