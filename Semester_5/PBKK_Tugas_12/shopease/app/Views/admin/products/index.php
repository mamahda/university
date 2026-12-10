<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('konten') ?>
<?php $admin = peran() === 'admin'; ?>
<div class="se-dash-head" data-enter>
    <div>
        <p class="se-pill"><?= $pager->getTotal() ?> produk</p>
        <h1 class="se-h1 se-h1--dash">Produk</h1>
        <p class="se-lead">Cari, saring, lalu buka produk untuk mengubah data atau gambarnya.</p>
    </div>
    <a class="btn btn-shop" href="<?= base_url('admin/products/create') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah produk</a>
</div>

<form class="se-filter" action="<?= base_url('admin/products') ?>" method="get" role="search">
    <div class="se-filter__q">
        <label class="se-label" for="q">Nama produk</label>
        <input class="form-control se-input" type="search" id="q" name="q" value="<?= esc($filter['q']) ?>" maxlength="100" placeholder="Misalnya kanvas">
    </div>
    <div>
        <label class="se-label" for="kategori">Kategori</label>
        <select class="form-select se-input" id="kategori" name="kategori">
            <option value="">Semua kategori</option>
            <?php foreach ($kategori as $k): ?>
                <option value="<?= $k['id_category'] ?>"<?= $filter['kategori'] === (string) $k['id_category'] ? ' selected' : '' ?>><?= esc($k['name']) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <div>
        <label class="se-label" for="status">Status</label>
        <select class="form-select se-input" id="status" name="status">
            <option value="">Semua status</option>
            <?php foreach (\App\Models\ProductModel::STATUS as $v => $t): ?>
                <option value="<?= $v ?>"<?= $filter['status'] === $v ? ' selected' : '' ?>><?= $t ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <div class="se-filter__go">
        <button class="btn btn-shop" type="submit">Terapkan</button>
        <?php if (array_filter($filter)): ?><a class="se-link" href="<?= base_url('admin/products') ?>">Hapus filter</a><?php endif ?>
    </div>
</form>

<?php if ($produk === []): ?>
    <div class="se-empty">
        <i class="bi bi-box-seam" aria-hidden="true"></i>
        <p class="se-h3">Tidak ada produk yang cocok</p>
        <p class="se-muted">Ubah kata pencarian atau filter, atau <a class="se-link" href="<?= base_url('admin/products/create') ?>">tambah produk baru</a>.</p>
    </div>
<?php else: ?>
    <div class="se-table-wrap">
        <table class="se-table se-table--prod">
            <thead>
                <tr><th scope="col">Produk</th><th scope="col">Kategori</th><th scope="col">Harga</th><th scope="col">Stok</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Aksi</span></th></tr>
            </thead>
            <tbody>
                <?php foreach ($produk as $p): ?>
                    <tr>
                        <td data-label="Produk">
                            <a class="se-prod" href="<?= base_url('admin/products/detail/' . $p['id_product']) ?>">
                                <?= view('admin/products/_thumb', ['file' => $p['thumbnail']]) ?>
                                <span><span class="se-prod__name"><?= esc($p['name']) ?></span><span class="se-prod__slug"><?= esc($p['slug']) ?></span></span>
                            </a>
                        </td>
                        <td data-label="Kategori"><?= esc($p['category_name']) ?></td>
                        <td data-label="Harga"><?= rupiah((float) $p['price']) ?></td>
                        <td data-label="Stok"><span class="se-qty se-qty--<?= kelas_stok($p['stock']) ?>"><?= (int) $p['stock'] ?></span></td>
                        <td data-label="Status"><span class="se-status se-status--<?= esc($p['status']) ?>"><?= label_status($p['status']) ?></span></td>
                        <td data-label="Aksi">
                            <div class="se-actions">
                                <a class="se-act" href="<?= base_url('admin/products/detail/' . $p['id_product']) ?>"><i class="bi bi-eye" aria-hidden="true"></i> Detail</a>
                                <a class="se-act" href="<?= base_url('admin/products/edit/' . $p['id_product']) ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Ubah</a>
                                <?php if ($admin): ?>
                                    <form action="<?= base_url('admin/products/delete/' . $p['id_product']) ?>" method="post" data-confirm="Hapus produk <?= esc($p['name']) ?> beserta semua gambarnya?">
                                        <?= csrf_field() ?>
                                        <button class="se-act se-act--danger" type="submit"><i class="bi bi-trash" aria-hidden="true"></i> Hapus</button>
                                    </form>
                                <?php endif ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php if ($pager->getPageCount() > 1): ?><?= $pager->links('default', 'shopease') ?><?php endif ?>
<?php endif ?>
<?= $this->endSection() ?>
