<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('konten') ?>
<?php $tabs = \App\Controllers\InventoryController::TABS; ?>
<div class="se-dash-head" data-enter>
    <div>
        <p class="se-pill">Gudang</p>
        <h1 class="se-h1 se-h1--dash">Inventori</h1>
        <p class="se-lead">Diurutkan dari stok paling sedikit. Ubah angka lalu tekan Simpan di baris itu.</p>
    </div>
</div>

<nav class="se-tabs" aria-label="Saring stok">
    <?php foreach ($tabs as $k => $t): ?>
        <a class="se-tab<?= $tab === $k ? ' active' : '' ?>" href="<?= base_url('admin/inventory' . ($k === 'all' ? '' : '?tab=' . $k)) ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= $t ?><?= $k === 'low' ? ' (1 sampai 5)' : ($k === 'empty' ? ' (0)' : '') ?> <span><?= $jumlah[$k] ?></span></a>
    <?php endforeach ?>
</nav>

<?php if ($produk === []): ?>
    <div class="se-empty">
        <i class="bi bi-check2-circle" aria-hidden="true"></i>
        <p class="se-h3">Tidak ada produk di daftar ini</p>
        <p class="se-muted">Semua stok aman untuk saat ini.</p>
    </div>
<?php else: ?>
    <div class="se-table-wrap">
        <table class="se-table">
            <thead><tr><th scope="col">Produk</th><th scope="col">Kategori</th><th scope="col">Stok sekarang</th><th scope="col">Ubah stok</th></tr></thead>
            <tbody>
                <?php foreach ($produk as $p): ?>
                    <?php $e = $galat[$p['id_product']] ?? null; ?>
                    <tr>
                        <td data-label="Produk"><a class="se-link" href="<?= base_url('admin/products/detail/' . $p['id_product']) ?>"><?= esc($p['name']) ?></a></td>
                        <td data-label="Kategori"><?= esc($p['category_name']) ?></td>
                        <td data-label="Stok"><span class="se-qty se-qty--<?= kelas_stok($p['stock']) ?>"><?= (int) $p['stock'] ?></span></td>
                        <td data-label="Ubah stok">
                            <form class="se-stockform" action="<?= base_url('admin/inventory/update/' . $p['id_product']) ?>" method="post" novalidate>
                                <?= csrf_field() ?>
                                <input type="hidden" name="tab" value="<?= esc($tab) ?>">
                                <label class="visually-hidden" for="stok-<?= $p['id_product'] ?>">Stok baru <?= esc($p['name']) ?></label>
                                <input class="form-control se-input se-input--qty<?= $e ? ' is-invalid' : '' ?>" type="number" id="stok-<?= $p['id_product'] ?>" name="stock" min="0" max="999999" step="1" value="<?= (int) $p['stock'] ?>" required>
                                <button class="btn btn-shop-2" type="submit">Simpan</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
<?php endif ?>
<?= $this->endSection() ?>
