<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('konten') ?>
<div data-enter>
    <p class="se-pill">Operator</p>
    <h1 class="se-h1 se-h1--dash">Pelanggan yang perlu dilayani</h1>
    <p class="se-lead">Operator melihat akun customer saja. Data admin dan operator lain tidak ditampilkan di sini.</p>
</div>

<div class="row g-3 se-stats">
    <div class="col-6 col-xl-3"><div class="se-stat"><span class="se-stat__label">Customer terdaftar</span><span class="se-stat__value"><?= $customer ?></span></div></div>
    <div class="col-6 col-xl-3"><div class="se-stat"><span class="se-stat__label">Jam layanan</span><span class="se-stat__value se-stat__value--sm">08.00–17.00</span></div></div>
</div>

<h2 class="se-h3 mt-5 mb-3">Customer terbaru</h2>
<div class="se-table-wrap">
    <table class="se-table">
        <thead>
            <tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">Nomor HP</th><th scope="col">Alamat</th><th scope="col">Terdaftar</th></tr>
        </thead>
        <tbody>
            <?php foreach ($pelanggan as $u): ?>
                <tr>
                    <td data-label="Nama"><span class="se-user"><span class="se-avatar" aria-hidden="true"><?= esc(inisial($u['name'])) ?></span><?= esc($u['name']) ?></span></td>
                    <td data-label="Email"><?= esc($u['email']) ?></td>
                    <td data-label="Nomor HP"><?= esc($u['phone'] ?? '-') ?></td>
                    <td data-label="Alamat"><?= esc($u['address'] ?? '-') ?></td>
                    <td data-label="Terdaftar"><?= esc(date('d-m-Y H:i', strtotime($u['created_at']))) ?></td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
