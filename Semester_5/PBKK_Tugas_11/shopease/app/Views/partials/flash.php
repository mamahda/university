<?php
// Pesan satu kali dari redirect()->with(): sukses, penolakan akses, dan info.
$pesanFlash = array_filter([
    'ok'   => session('sukses'),
    'err'  => session('galat_halaman'),
    'info' => session('info'),
]);
$ikon = ['ok' => 'bi-check-circle-fill', 'err' => 'bi-shield-exclamation', 'info' => 'bi-info-circle-fill'];
?>
<?php if ($pesanFlash !== [] && empty($tanpaFlash)): ?>
    <div class="se-flash">
        <div class="container-xl se-wrap">
            <?php foreach ($pesanFlash as $jenis => $isi): ?>
                <div class="se-alert se-alert--<?= $jenis ?>" role="<?= $jenis === 'err' ? 'alert' : 'status' ?>">
                    <i class="bi <?= $ikon[$jenis] ?>" aria-hidden="true"></i>
                    <span><?= esc($isi) ?></span>
                </div>
            <?php endforeach ?>
        </div>
    </div>
<?php endif ?>
