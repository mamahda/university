<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('konten') ?>
<div data-enter>
    <p class="se-pill">Admin</p>
    <h1 class="se-h1 se-h1--dash">Ringkasan pengguna ShopEase</h1>
    <p class="se-lead">Jumlah akun per peran dan pendaftar terbaru, diambil langsung dari tabel <code>users</code>.</p>
</div>

<div class="row g-3 se-stats">
    <div class="col-6 col-xl-3"><div class="se-stat"><span class="se-stat__label">Semua pengguna</span><span class="se-stat__value"><?= $total ?></span></div></div>
    <div class="col-6 col-xl-3"><div class="se-stat"><span class="se-stat__label">Customer</span><span class="se-stat__value"><?= $jumlah['customer'] ?></span></div></div>
    <div class="col-6 col-xl-3"><div class="se-stat"><span class="se-stat__label">Operator</span><span class="se-stat__value"><?= $jumlah['operator'] ?></span></div></div>
    <div class="col-6 col-xl-3"><div class="se-stat"><span class="se-stat__label">Admin</span><span class="se-stat__value"><?= $jumlah['admin'] ?></span></div></div>
</div>

<h2 class="se-h3 mt-5 mb-3">Pengguna terbaru</h2>
<div class="se-table-wrap">
    <table class="se-table">
        <thead>
            <tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">Peran</th><th scope="col">Nomor HP</th><th scope="col">Terdaftar</th></tr>
        </thead>
        <tbody>
            <?php foreach ($pengguna as $u): ?>
                <tr>
                    <td data-label="Nama"><span class="se-user"><span class="se-avatar" aria-hidden="true"><?= esc(inisial($u['name'])) ?></span><?= esc($u['name']) ?></span></td>
                    <td data-label="Email"><?= esc($u['email']) ?></td>
                    <td data-label="Peran"><span class="se-role se-role--<?= esc($u['role']) ?>"><?= label_peran($u['role']) ?></span></td>
                    <td data-label="Nomor HP"><?= esc($u['phone'] ?? '-') ?></td>
                    <td data-label="Terdaftar"><?= esc(date('d-m-Y H:i', strtotime($u['created_at']))) ?></td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
