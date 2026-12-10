<?= $this->extend('layouts/main') ?>

<?= $this->section('konten') ?>

<section class="se-page-head" data-enter>
    <div class="container-xl se-wrap">
        <div class="row g-4 align-items-center">
            <div class="col-12 col-lg-6">
                <p class="se-pill">Tentang kami</p>
                <h1 class="se-h1">Toko kecil dari Sukolilo, Surabaya</h1>
                <p class="se-lead">ShopEase dimulai tahun 2024 dari satu meja kemas di kamar kos. Kami menjual barang yang kami pakai sendiri: tas, sepatu, jam, dan beberapa perlengkapan meja.</p>
                <p class="se-body">Setiap barang kami foto, timbang, dan cek jahitannya sebelum tampil di toko. Kalau kami ragu, barang itu tidak kami jual.</p>
            </div>
            <div class="col-12 col-lg-5 offset-lg-1">
                <div class="se-frame">
                    <img src="<?= aset('img/photo-f201958751-960.jpg') ?>" width="960" height="540" decoding="async"
                         alt="Dompet kulit hitam lipat dua di atas papan kayu">
                </div>
            </div>
        </div>
    </div>
</section>

<section class="se-band" aria-labelledby="janji">
    <div class="container-xl se-wrap">
        <p class="se-band__label">Janji ShopEase</p>
        <h2 class="se-band__title" id="janji">Barang yang sampai sama dengan foto di toko.</h2>
        <p class="se-band__text">Tidak cocok dengan fotonya, kami tanggung ongkir kirim baliknya.</p>
    </div>
</section>

<section class="se-section" id="pegangan" aria-labelledby="empat-pegangan">
    <div class="container-xl se-wrap">
        <h2 class="se-h2" id="empat-pegangan">Empat pegangan kami</h2>
        <div class="row g-3 g-lg-4">
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="se-tile">
                    <i class="bi bi-tag se-points__icon" aria-hidden="true"></i>
                    <h3 class="se-h3">Harga jujur</h3>
                    <p>Harga di toko sudah termasuk pajak. Tidak ada biaya tambahan di kasir.</p>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="se-tile">
                    <i class="bi bi-box-seam se-points__icon" aria-hidden="true"></i>
                    <h3 class="se-h3">Kemasan rapi</h3>
                    <p>Kardus tebal, bubble wrap, dan selotip kertas yang bisa didaur ulang.</p>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="se-tile">
                    <i class="bi bi-arrow-repeat se-points__icon" aria-hidden="true"></i>
                    <h3 class="se-h3">Retur 7 hari</h3>
                    <p>Kirim balik dalam 7 hari sejak barang tiba, tanpa perlu alasan panjang.</p>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="se-tile">
                    <i class="bi bi-chat-dots se-points__icon" aria-hidden="true"></i>
                    <h3 class="se-h3">Dibalas manusia</h3>
                    <p>Pesan Anda dibaca dan dibalas oleh tim kami, bukan bot otomatis.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
