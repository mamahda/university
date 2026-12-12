<div class="row">
	<?php foreach ($kartu as $c): /* [warna, label, nilai, ikon] */ ?>
	<div class="col-xl-3 col-md-6 mb-4">
		<div class="card border-left-<?= $c[0] ?> shadow h-100 py-2"><div class="card-body">
			<div class="row no-gutters align-items-center">
				<div class="col mr-2">
					<div class="text-xs font-weight-bold text-<?= $c[0] ?> text-uppercase mb-1"><?= $c[1] ?></div>
					<div class="h5 mb-0 font-weight-bold text-gray-800"><?= html_escape($c[2]) ?></div>
				</div>
				<div class="col-auto"><i class="fas <?= $c[3] ?> fa-2x text-gray-300"></i></div>
			</div>
		</div></div>
	</div>
	<?php endforeach; ?>
</div>
