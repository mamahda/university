<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('konten') ?>
<div class="se-dash-head" data-enter>
    <div>
        <p class="se-pill">Katalog</p>
        <h1 class="se-h1 se-h1--dash">Dashboard produk</h1>
        <p class="se-lead">Angka dihitung langsung dari tabel <code>products</code> setiap kali halaman dibuka.</p>
    </div>
    <a class="btn btn-shop" href="<?= base_url('admin/products/create') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah produk</a>
</div>

<div class="row g-3 se-stats">
    <div class="col-6 col-xl-3"><div class="se-stat"><span class="se-stat__label">Total produk</span><span class="se-stat__value"><?= (int) $r['total'] ?></span></div></div>
    <div class="col-6 col-xl-3"><div class="se-stat"><span class="se-stat__label">Kategori</span><span class="se-stat__value"><?= (int) $jmlKat ?></span></div></div>
    <div class="col-6 col-xl-3"><div class="se-stat"><span class="se-stat__label">Tersedia / tidak</span><span class="se-stat__value"><?= (int) $r['available'] ?><small> / <?= (int) $r['unavailable'] ?></small></span></div></div>
    <div class="col-6 col-xl-3"><div class="se-stat"><span class="se-stat__label">Total unit di gudang</span><span class="se-stat__value"><?= number_format((int) $r['units'], 0, ',', '.') ?></span></div></div>
    <div class="col-6 col-xl-3"><a class="se-stat se-stat--link se-stat--low" href="<?= base_url('admin/inventory?tab=low') ?>"><span class="se-stat__label">Stok rendah (1 sampai 5)</span><span class="se-stat__value"><?= (int) $r['low'] ?></span></a></div>
    <div class="col-6 col-xl-3"><a class="se-stat se-stat--link se-stat--empty" href="<?= base_url('admin/inventory?tab=empty') ?>"><span class="se-stat__label">Stok habis</span><span class="se-stat__value"><?= (int) $r['empty'] ?></span></a></div>
    <div class="col-12 col-xl-6"><div class="se-stat se-stat--inv"><span class="se-stat__label">Nilai persediaan (harga × stok)</span><span class="se-stat__value"><?= rupiah((float) $r['value']) ?></span></div></div>
</div>

<div class="row g-4 mt-2">
    <div class="col-xl-5">
        <h2 class="se-h3 mt-4 mb-3">Produk per kategori</h2>
        <?php $maks = max(array_map(static fn ($k) => (int) $k['total_products'], $perKat) ?: [1]) ?: 1; ?>
        <ul class="se-bars">
            <?php foreach ($perKat as $k): ?>
                <li class="se-bars__row">
                    <span class="se-bars__name"><?= esc($k['name']) ?></span>
                    <span class="se-bars__track" aria-hidden="true"><span class="se-bars__fill" style="width: <?= round((int) $k['total_products'] / $maks * 100) ?>%"></span></span>
                    <span class="se-bars__val"><?= (int) $k['total_products'] ?></span>
                </li>
            <?php endforeach ?>
        </ul>
    </div>
    <div class="col-xl-7">
        <h2 class="se-h3 mt-4 mb-3">Produk terbaru</h2>
        <div class="se-table-wrap">
            <table class="se-table">
                <thead><tr><th scope="col">Produk</th><th scope="col">Kategori</th><th scope="col">Harga</th><th scope="col">Stok</th></tr></thead>
                <tbody>
                    <?php foreach ($terbaru as $p): ?>
                        <tr>
                            <td data-label="Produk"><a class="se-prod" href="<?= base_url('admin/products/detail/' . $p['id_product']) ?>"><?= view('admin/products/_thumb', ['file' => $p['thumbnail'], 'sm' => true]) ?><?= esc($p['name']) ?></a></td>
                            <td data-label="Kategori"><?= esc($p['category_name']) ?></td>
                            <td data-label="Harga"><?= rupiah((float) $p['price']) ?></td>
                            <td data-label="Stok"><span class="se-qty se-qty--<?= kelas_stok($p['stock']) ?>"><?= (int) $p['stock'] ?></span></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
