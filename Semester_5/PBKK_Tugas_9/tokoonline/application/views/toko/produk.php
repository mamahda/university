<nav aria-label="breadcrumb"><ol class="breadcrumb bg-transparent px-0">
	<li class="breadcrumb-item"><a class="text-brand" href="<?= site_url('katalog') ?>">Katalog</a></li>
	<li class="breadcrumb-item"><a class="text-brand" href="<?= site_url('katalog?kategori='.$p['slug']) ?>"><?= html_escape($p['kategori']) ?></a></li>
	<li class="breadcrumb-item active"><?= html_escape($p['nama']) ?></li>
</ol></nav>
<div class="card mb-4">
	<div class="row no-gutters">
		<div class="col-md-5"><?= gambar_produk($p, 340) ?></div>
		<div class="col-md-7"><div class="card-body p-4">
			<span class="badge badge-light"><?= html_escape($p['kategori']) ?></span>
			<h1 class="h3 font-weight-bold mt-2"><?= html_escape($p['nama']) ?></h1>
			<div class="h3 text-brand font-weight-bold"><?= rupiah($p['harga']) ?></div>
			<p class="text-muted"><?= nl2br(html_escape($p['deskripsi'])) ?></p>
			<p class="small">Stok: <b><?= $p['stok'] ?></b><?= $di_keranjang ? ' &middot; '.$di_keranjang.' sudah di keranjang' : '' ?></p>
			<?php $sisa = $p['stok'] - $di_keranjang; if ($sisa > 0): ?>
			<?= form_open('keranjang/tambah', array('class' => 'form-inline')) ?>
				<input type="hidden" name="produk_id" value="<?= $p['id'] ?>">
				<label class="mr-2" for="qty">Jumlah</label>
				<input type="number" id="qty" name="qty" value="1" min="1" max="<?= $sisa ?>" class="form-control mr-2 mb-2 mb-sm-0" style="width: 90px">
				<button class="btn btn-brand"><i class="fas fa-cart-plus"></i> Tambah ke keranjang</button>
			<?= form_close() ?>
			<small class="text-muted d-block mt-2">Maksimal <?= $sisa ?> lagi sesuai stok.</small>
			<?php else: ?>
			<button class="btn btn-secondary" disabled><?= $p['stok'] ? 'Seluruh stok sudah di keranjang' : 'Stok habis' ?></button>
			<?php endif; ?>
		</div></div>
	</div>
</div>
<?php if ($serupa): ?>
<h2 class="h5 font-weight-bold mb-3">Produk serupa</h2>
<div class="row">
	<?php foreach ($serupa as $s): ?>
	<div class="col-6 col-md-3 mb-4">
		<a href="<?= site_url('produk/'.$s['id']) ?>" class="text-reset text-decoration-none"><div class="card produk-card h-100">
			<?= gambar_produk($s, 120) ?>
			<div class="card-body p-3"><div class="small"><?= html_escape($s['nama']) ?></div><div class="harga"><?= rupiah($s['harga']) ?></div></div>
		</div></a>
	</div>
	<?php endforeach; ?>
</div>
<?php endif; ?>
