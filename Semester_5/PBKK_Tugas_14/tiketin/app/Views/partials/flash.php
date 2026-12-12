<?php foreach (['success', 'error'] as $k): if ($m = session()->getFlashdata($k)): ?>
  <p class="flash <?= $k ?>" role="<?= $k === 'error' ? 'alert' : 'status' ?>"><?= esc($m) ?></p>
<?php endif; endforeach ?>
<?php if ($errs = session()->getFlashdata('errors')): ?>
  <div class="flash error" role="alert"><?= implode('<br>', array_map('esc', (array) $errs)) ?></div>
<?php endif ?>
