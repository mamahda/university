<?php
// Pesan di atas formulir login dan registrasi.
$daftar = array_filter([
    'ok'   => session('sukses'),
    'err'  => session('galat_form') ?? (! empty(session('galat')) ? 'Ada ' . count(session('galat')) . ' kolom yang perlu diperbaiki.' : null),
    'info' => session('info'),
]);
$ikon = ['ok' => 'bi-check-circle-fill', 'err' => 'bi-exclamation-circle-fill', 'info' => 'bi-info-circle-fill'];
?>
<?php foreach ($daftar as $jenis => $isi): ?>
    <div class="se-alert se-alert--<?= $jenis ?>" role="<?= $jenis === 'err' ? 'alert' : 'status' ?>">
        <i class="bi <?= $ikon[$jenis] ?>" aria-hidden="true"></i>
        <span><?= esc($isi) ?></span>
    </div>
<?php endforeach ?>
