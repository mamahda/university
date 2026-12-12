<?php $p = $this->config->item('profil'); ?>
</div>
</div>
<footer class="sticky-footer bg-white">
	<div class="container my-auto"><div class="copyright text-center my-auto">
		<span>&copy; <?= date('Y') ?> <?= html_escape($p['nama']) ?> (<?= html_escape($p['nrp']) ?>) &middot; <?= html_escape($p['kelas']) ?></span>
	</div></div>
</footer>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery.easing@1.4.1/jquery.easing.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/startbootstrap-sb-admin-2@4.1.4/js/sb-admin-2.min.js"></script>
<script>if (window.innerWidth < 768) document.getElementById("accordionSidebar").classList.add("toggled");</script>
</body>
</html>
