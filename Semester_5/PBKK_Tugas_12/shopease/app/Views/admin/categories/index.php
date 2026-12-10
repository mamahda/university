<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('konten') ?>
<?php $admin = peran() === 'admin'; ?>
<div class="se-dash-head" data-enter>
    <div>
        <p class="se-pill"><?= count($kategori) ?> kategori</p>
        <h1 class="se-h1 se-h1--dash">Kategori</h1>
        <p class="se-lead">Kategori yang masih dipakai produk tidak bisa dihapus.</p>
    </div>
    <a class="btn btn-shop" href="<?= base_url('admin/categories/create') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah kategori</a>
</div>

<div class="se-table-wrap">
    <table class="se-table">
        <thead>
            <tr><th scope="col">Nama</th><th scope="col">Slug</th><th scope="col">Deskripsi</th><th scope="col">Produk</th><th scope="col"><span class="visually-hidden">Aksi</span></th></tr>
        </thead>
        <tbody>
            <?php foreach ($kategori as $k): ?>
                <tr>
                    <td data-label="Nama"><strong><?= esc($k['name']) ?></strong></td>
                    <td data-label="Slug"><code><?= esc($k['slug']) ?></code></td>
                    <td data-label="Deskripsi" class="se-muted"><?= esc($k['description'] ?: '-') ?></td>
                    <td data-label="Produk"><a class="se-link" href="<?= base_url('admin/products?kategori=' . $k['id_category']) ?>"><?= (int) $k['total_products'] ?> produk</a></td>
                    <td data-label="Aksi">
                        <div class="se-actions">
                            <a class="se-act" href="<?= base_url('admin/categories/edit/' . $k['id_category']) ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Ubah</a>
                            <?php if ($admin): ?>
                                <form action="<?= base_url('admin/categories/delete/' . $k['id_category']) ?>" method="post" data-confirm="Hapus kategori <?= esc($k['name']) ?>?">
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
<?= $this->endSection() ?>
