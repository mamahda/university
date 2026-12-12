<div class="container py-5">
	<h1 class="h2 font-weight-bold mb-4">Tentang Saya</h1>
	<div class="row">
		<div class="col-lg-8 mb-4">
			<div class="card h-100"><div class="card-body">
				<h2 class="h5 font-weight-bold text-primary"><?= html_escape($p['nama']) ?></h2>
				<p><?= html_escape($p['bio']) ?></p>
				<table class="table table-sm table-borderless mb-0">
					<tr><th class="w-25">NRP</th><td><?= html_escape($p['nrp']) ?></td></tr>
					<tr><th>Program studi</th><td><?= html_escape($p['prodi']) ?></td></tr>
					<tr><th>Kampus</th><td><?= html_escape($p['kampus']) ?></td></tr>
					<tr><th>Kelas</th><td><?= html_escape($p['kelas']) ?></td></tr>
				</table>
			</div></div>
		</div>
		<div class="col-lg-4 mb-4">
			<div class="card mb-4"><div class="card-body">
				<h3 class="h6 font-weight-bold text-uppercase text-muted">Minat</h3>
				<ul class="mb-0 pl-3"><?php foreach ($p['minat'] as $m): ?><li><?= html_escape($m) ?></li><?php endforeach; ?></ul>
			</div></div>
			<div class="card"><div class="card-body">
				<h3 class="h6 font-weight-bold text-uppercase text-muted">Keahlian</h3>
				<?php foreach ($p['keahlian'] as $k): ?><span class="badge badge-soft"><?= html_escape($k) ?></span><?php endforeach; ?>
			</div></div>
		</div>
	</div>
</div>
