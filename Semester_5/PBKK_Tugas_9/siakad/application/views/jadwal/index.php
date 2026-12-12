<div class="d-sm-flex align-items-center justify-content-between mb-4">
	<h1 class="h3 mb-2 mb-sm-0 text-gray-800"><?= $judul ?></h1>
	<span class="badge badge-success p-2">Periode <?= html_escape($this->config->item('periode_aktif')) ?></span>
</div>
<div class="row">
	<?php foreach ($per_hari as $hari => $rows): ?>
	<div class="col-md-6 col-xl mb-4">
		<div class="card shadow h-100">
			<div class="card-header py-2 font-weight-bold text-success"><?= $hari ?></div>
			<div class="card-body p-2">
				<?php foreach ($rows as $r): ?>
				<div class="border-left-success bg-light rounded p-2 mb-2 small">
					<div class="font-weight-bold text-gray-800"><?= jam($r['jam_mulai']) ?> - <?= jam($r['jam_selesai']) ?></div>
					<div><?= html_escape($r['mk_nama']) ?> <?= html_escape($r['nama_kelas']) ?> <span class="text-muted">(<?= $r['sks'] ?> SKS)</span></div>
					<div class="text-muted"><i class="fas fa-door-open"></i> <?= html_escape($r['ruang']) ?>
						<?php if ($user['role'] === 'mahasiswa'): ?>&middot; <?= html_escape($r['dosen_nama']) ?><?php else: ?>&middot; <?= $r['terisi'] ?> peserta<?php endif; ?>
					</div>
				</div>
				<?php endforeach; ?>
				<?php if ( ! $rows): ?><div class="text-muted small text-center py-3">Tidak ada kelas</div><?php endif; ?>
			</div>
		</div>
	</div>
	<?php endforeach; ?>
</div>
