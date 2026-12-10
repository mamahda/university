<?= $this->extend('layouts/main') ?>

<?= $this->section('konten') ?>
<section class="se-page-head" data-enter>
    <div class="container-xl se-wrap">
        <div class="row g-5 align-items-start">
            <div class="col-12 col-lg-5">
                <p class="se-pill">Profil</p>
                <h1 class="se-h1">Akun <?= esc($user['name']) ?></h1>
                <p class="se-lead">Kartu anggota dan halaman yang boleh kamu buka dengan peran <?= label_peran($user['role']) ?>.</p>

                <div class="se-member se-member--<?= esc($user['role']) ?> se-member--big">
                    <div class="se-member__head"><span class="se-mark se-mark--inv" aria-hidden="true"></span>ShopEase <span class="se-member__role"><?= label_peran($user['role']) ?></span></div>
                    <div class="se-member__body">
                        <span class="se-avatar se-avatar--lg" aria-hidden="true"><?= esc(inisial($user['name'])) ?></span>
                        <div>
                            <p class="se-member__name"><?= esc($user['name']) ?></p>
                            <p class="se-member__line">Anggota sejak <?= esc(date('d-m-Y', strtotime($user['created_at']))) ?></p>
                        </div>
                    </div>
                    <p class="se-member__no">No. anggota SE-<?= str_pad((string) $user['id_user'], 5, '0', STR_PAD_LEFT) ?></p>
                </div>
            </div>

            <div class="col-12 col-lg-6 offset-lg-1">
                <h2 class="se-h3">Data akun</h2>
                <dl class="se-info mt-3">
                    <div class="se-info__row"><dt><i class="bi bi-envelope" aria-hidden="true"></i> Email</dt><dd><?= esc($user['email']) ?></dd></div>
                    <div class="se-info__row"><dt><i class="bi bi-telephone" aria-hidden="true"></i> Nomor HP</dt><dd><?= esc($user['phone'] ?? 'Belum diisi') ?></dd></div>
                    <div class="se-info__row"><dt><i class="bi bi-geo-alt" aria-hidden="true"></i> Alamat</dt><dd><?= esc($user['address'] ?? 'Belum diisi') ?></dd></div>
                    <div class="se-info__row"><dt><i class="bi bi-person-badge" aria-hidden="true"></i> Peran</dt><dd><?= label_peran($user['role']) ?></dd></div>
                </dl>

                <h2 class="se-h3 mt-5">Peta akses</h2>
                <ul class="se-access list-unstyled">
                    <?php foreach ($akses as $a): ?>
                        <li class="se-access__row <?= $a['boleh'] ? 'is-ok' : 'is-no' ?>">
                            <i class="bi <?= $a['boleh'] ? 'bi-check-circle-fill' : 'bi-lock-fill' ?>" aria-hidden="true"></i>
                            <span class="se-access__name"><?= esc($a['nama']) ?></span>
                            <code><?= esc($a['alamat']) ?></code>
                            <span class="se-access__state"><?= $a['boleh'] ? 'Boleh dibuka' : 'Ditolak' ?></span>
                        </li>
                    <?php endforeach ?>
                </ul>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
