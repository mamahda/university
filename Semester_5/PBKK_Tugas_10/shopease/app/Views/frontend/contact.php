<?= $this->extend('layouts/main') ?>

<?= $this->section('konten') ?>
<?php
$galat = session('galat') ?? [];
$sukses = session('sukses');

// Kelas dan atribut untuk kolom yang gagal divalidasi.
$kolom = static function (string $nama) use ($galat): string {
    if (! isset($galat[$nama])) {
        return 'class="form-control se-input"';
    }

    return 'class="form-control se-input is-invalid" aria-invalid="true" aria-describedby="galat-' . $nama . '"';
};
?>

<section class="se-page-head se-page-head--contact" data-enter>
    <div class="container-xl se-wrap">
        <div class="row g-5">
            <div class="col-12 col-lg-5">
                <p class="se-pill">Contact</p>
                <h1 class="se-h1">Hubungi tim ShopEase</h1>
                <p class="se-lead">Tanya soal ukuran, pesanan, atau retur. Kami membalas lewat email dalam satu hari kerja.</p>

                <dl class="se-info">
                    <div class="se-info__row">
                        <dt><i class="bi bi-envelope" aria-hidden="true"></i> Email</dt>
                        <dd>halo@shopease.example</dd>
                    </div>
                    <div class="se-info__row">
                        <dt><i class="bi bi-telephone" aria-hidden="true"></i> Telepon</dt>
                        <dd>0800-SHOPEASE</dd>
                    </div>
                    <div class="se-info__row">
                        <dt><i class="bi bi-geo-alt" aria-hidden="true"></i> Alamat</dt>
                        <dd>Jalan Raya ITS, Sukolilo, Surabaya</dd>
                    </div>
                    <div class="se-info__row">
                        <dt><i class="bi bi-clock" aria-hidden="true"></i> Jam layanan</dt>
                        <dd>Senin sampai Jumat, 08.00 sampai 17.00 WIB</dd>
                    </div>
                </dl>
            </div>

            <div class="col-12 col-lg-6 offset-lg-1">
                <div class="se-form-card">
                    <h2 class="se-h3">Kirim pesan</h2>

                    <?php if ($sukses): ?>
                        <div class="alert se-alert se-alert--ok" role="status">
                            <i class="bi bi-check-circle-fill" aria-hidden="true"></i> <?= esc($sukses) ?>
                        </div>
                    <?php elseif ($galat !== []): ?>
                        <div class="alert se-alert se-alert--err" role="alert">
                            <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                            Ada <?= count($galat) ?> kolom yang perlu diperbaiki.
                        </div>
                    <?php endif ?>

                    <form action="<?= base_url('contact') ?>" method="post" novalidate>
                        <?= csrf_field() ?>

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="nama" class="form-label se-label">Nama</label>
                                <input type="text" id="nama" name="nama" autocomplete="name" value="<?= old('nama') ?>" <?= $kolom('nama') ?>>
                                <?php if (isset($galat['nama'])): ?><div class="invalid-feedback" id="galat-nama"><?= esc($galat['nama']) ?></div><?php endif ?>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="email" class="form-label se-label">Email</label>
                                <input type="email" id="email" name="email" autocomplete="email" value="<?= old('email') ?>" <?= $kolom('email') ?>>
                                <?php if (isset($galat['email'])): ?><div class="invalid-feedback" id="galat-email"><?= esc($galat['email']) ?></div><?php endif ?>
                            </div>
                            <div class="col-12">
                                <label for="subjek" class="form-label se-label">Subjek</label>
                                <input type="text" id="subjek" name="subjek" value="<?= old('subjek') ?>" <?= $kolom('subjek') ?>>
                                <?php if (isset($galat['subjek'])): ?><div class="invalid-feedback" id="galat-subjek"><?= esc($galat['subjek']) ?></div><?php endif ?>
                            </div>
                            <div class="col-12">
                                <label for="pesan" class="form-label se-label">Pesan</label>
                                <textarea id="pesan" name="pesan" rows="5" <?= $kolom('pesan') ?>><?= old('pesan') ?></textarea>
                                <?php if (isset($galat['pesan'])): ?><div class="invalid-feedback" id="galat-pesan"><?= esc($galat['pesan']) ?></div><?php endif ?>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-shop btn-lg se-btn-block">Kirim pesan</button>
                                <p class="se-note">Balasan masuk ke email Anda dalam satu hari kerja.</p>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
