</div>
</main>
<footer class="bg-white border-top py-4">
	<div class="container d-flex flex-column flex-md-row justify-content-between small text-muted">
		<span>&copy; <?= date('Y') ?> <?= $this->config->item('nama_toko') ?> &middot; toko kebutuhan mahasiswa</span>
		<span>Ongkir <?= rupiah($this->config->item('ongkir')) ?>, gratis mulai belanja <?= rupiah($this->config->item('gratis_min')) ?></span>
	</div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
