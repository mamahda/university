<?php

namespace App\Libraries;

use App\Models\ProductImageModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

/**
 * Memeriksa dan menyimpan gambar produk ke public/uploads/products.
 * Semua berkas diperiksa dulu; satu saja tidak lolos, seluruh kiriman ditolak.
 */
class ProductUpload
{
    public const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    public const MAX_BYTES   = 2 * 1024 * 1024;
    public const MAX_SIDE    = 6000;
    public const MAX_FILES   = 3;
    public const MAX_PER_ITEM = 8;

    public static function folder(): string
    {
        return FCPATH . 'uploads/products/';
    }

    /**
     * Ambil berkas yang benar-benar dipilih dari input images[].
     *
     * @return list<UploadedFile>
     */
    public static function chosen(?array $files): array
    {
        return array_values(array_filter($files ?? [], static fn ($f) => $f instanceof UploadedFile && $f->getError() !== UPLOAD_ERR_NO_FILE));
    }

    /**
     * Periksa semua berkas. Mengembalikan pesan galat pertama, atau null bila semuanya lolos.
     *
     * @param list<UploadedFile> $files
     */
    public function check(array $files, int $sudahAda = 0): ?string
    {
        if (count($files) > self::MAX_FILES) {
            return 'Pilih paling banyak ' . self::MAX_FILES . ' gambar dalam satu kali simpan.';
        }
        if ($sudahAda + count($files) > self::MAX_PER_ITEM) {
            return 'Satu produk paling banyak punya ' . self::MAX_PER_ITEM . ' gambar. Hapus gambar lama dulu.';
        }

        foreach ($files as $f) {
            $nama = esc($f->getClientName());
            if (! $f->isValid()) {
                return "Berkas {$nama} gagal diunggah. Coba pilih ulang.";
            }
            if ($f->getSize() > self::MAX_BYTES) {
                return "Berkas {$nama} lebih dari 2 MB.";
            }
            // MIME dibaca dari isi berkas, bukan dari nama atau ekstensinya.
            $info = @getimagesize($f->getTempName());
            if (! isset(self::TYPES[$f->getMimeType()]) || ! $info) {
                return "Berkas {$nama} bukan gambar JPG, PNG, atau WEBP.";
            }
            if (max($info[0], $info[1]) > self::MAX_SIDE) {
                return "Gambar {$nama} lebih dari 6000 piksel di salah satu sisinya.";
            }
        }

        return null;
    }

    /**
     * Pindahkan berkas ke folder unggahan dengan nama acak. Nama yang sudah tersimpan
     * ditambahkan ke $saved, supaya bisa dihapus lagi bila transaksi gagal.
     *
     * @param list<UploadedFile> $files
     * @param list<string>       $saved
     */
    public function save(array $files, array &$saved): void
    {
        if (! is_dir(self::folder())) {
            mkdir(self::folder(), 0775, true);
        }

        foreach ($files as $f) {
            $ext = self::TYPES[$f->getMimeType()] ?? null;
            if ($ext === null) {
                throw new RuntimeException('Format gambar harus JPG, PNG, atau WEBP.');
            }
            $name = bin2hex(random_bytes(16)) . '.' . $ext;
            $f->move(self::folder(), $name);
            $saved[] = $name;
        }
    }

    /**
     * Hapus berkas fisik yang tidak lagi dipakai baris mana pun di product_images.
     *
     * @param list<string> $names
     */
    public function delete(array $names): void
    {
        $model = new ProductImageModel();
        foreach ($names as $name) {
            $path = self::folder() . basename($name);
            if (is_file($path) && ! $model->fileDipakai(basename($name))) {
                unlink($path);
            }
        }
    }
}
