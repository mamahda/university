<?php if ( ! $q && ! $slug): ?>
<div class="card mb-4 text-white" style="background: linear-gradient(120deg, #ff6a3d, #ff9a3d)">
	<div class="card-body p-4 p-md-5">
		<h1 class="font-weight-bold mb-2">Semua kebutuhan kuliah, satu lapak.</h1>
		<p class="mb-0">Alat tulis, buku, gadget, sampai camilan begadang. Gratis ongkir mulai <?= rupiah($this->config->item('gratis_min')) ?>.</p>
	</div>
</div>
<?php endif; ?>

<div class="chips mb-3">
	<a href="<?= site_url('katalog') ?>" class="chip<?= ! $slug ? ' active' : '' ?>">Semua</a>
	<?php foreach ($kategori_nav as $k): ?>
	<a href="<?= site_url('katalog?kategori='.$k['slug']) ?>" class="chip<?= $slug === $k['slug'] ? ' active' : '' ?>"><i class="fas <?= $k['ikon'] ?>"></i> <?= html_escape($k['nama']) ?></a>
	<?php endforeach; ?>
</div>

<?php if ($q): ?><p class="text-muted">Hasil pencarian "<b><?= html_escape($q) ?></b>": <?= count($produk) ?> produk</p><?php endif; ?>

<div class="row">
	<?php foreach ($produk as $p): ?>
	<div class="col-6 col-md-4 col-lg-3 mb-4">
		<a href="<?= site_url('produk/'.$p['id']) ?>" class="text-reset text-decoration-none">
			<div class="card produk-card h-100"<?= $p['stok'] == 0 ? ' style="opacity:.6"' : '' ?>>
				<?= gambar_produk($p, 150) ?>
				<div class="card-body p-3">
					<div class="small text-muted"><?= html_escape($p['kategori']) ?></div>
					<div class="font-weight-600 mb-1" style="min-height: 2.6em"><?= html_escape($p['nama']) ?></div>
					<div class="harga"><?= rupiah($p['harga']) ?></div>
					<div class="small mt-1">
						<?php if ($p['stok'] == 0): ?><span class="text-danger font-weight-bold">Stok habis</span>
						<?php elseif ($p['stok'] <= $this->config->item('stok_tipis')): ?><span class="text-warning font-weight-bold">Sisa <?= $p['stok'] ?></span>
						<?php else: ?><span class="text-success">Stok <?= $p['stok'] ?></span><?php endif; ?>
					</div>
				</div>
			</div>
		</a>
	</div>
	<?php endforeach; ?>
	<?php if ( ! $produk): ?><div class="col"><div class="alert alert-light">Produk tidak ditemukan.</div></div><?php endif; ?>
</div>
