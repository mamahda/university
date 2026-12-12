</div>
</div>
<footer class="sticky-footer bg-white">
	<div class="container my-auto"><div class="copyright text-center my-auto">
		<span>SIAKAD &middot; Latihan 2 PBKK &middot; Periode <?= html_escape($this->config->item('periode_aktif')) ?></span>
	</div></div>
</footer>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery.easing@1.4.1/jquery.easing.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/startbootstrap-sb-admin-2@4.1.4/js/sb-admin-2.min.js"></script>
<script>if (window.innerWidth < 768) document.getElementById("accordionSidebar").classList.add("toggled");</script>
<script>
// Pencarian tabel langsung di browser.
document.querySelectorAll(".cari-tabel").forEach(function (c) {
	c.addEventListener("input", function () {
		var q = c.value.toLowerCase();
		document.querySelectorAll(c.dataset.target + " tbody tr").forEach(function (r) { r.style.display = r.textContent.toLowerCase().indexOf(q) > -1 ? "" : "none"; });
	});
});
</script>
</body>
</html>
