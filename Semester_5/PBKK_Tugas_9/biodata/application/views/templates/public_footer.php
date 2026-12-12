</main>
<footer class="py-4 mt-5 border-top bg-white">
	<div class="container d-flex flex-column flex-md-row justify-content-between small">
		<span>&copy; <?= date('Y') ?> <?= html_escape($p['nama']) ?> &middot; <?= html_escape($p['nrp']) ?></span>
		<span><?= html_escape($p['prodi']) ?>, <?= html_escape($p['kampus']) ?></span>
	</div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
