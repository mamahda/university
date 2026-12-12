<?php $e = session('errors')[$f] ?? null; if ($e): ?><span class="err" id="<?= $f ?>-err"><?= esc($e) ?></span><?php endif ?>
