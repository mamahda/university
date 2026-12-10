<?php $src = gambar_produk($file ?? null); ?>
<span class="se-thumb<?= empty($sm) ? '' : ' se-thumb--sm' ?>"><?php if ($src): ?><img src="<?= $src ?>" width="96" height="72" alt="" loading="lazy"><?php else: ?><i class="bi bi-image" aria-hidden="true"></i><?php endif ?></span>
