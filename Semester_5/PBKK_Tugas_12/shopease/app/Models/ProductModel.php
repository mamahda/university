<?php

namespace App\Models;

use App\Models\Traits\SlugUnik;
use CodeIgniter\Model;

class ProductModel extends Model
{
    use SlugUnik;

    public const STATUS = ['tersedia' => 'Tersedia', 'tidak_tersedia' => 'Tidak tersedia'];

    protected $table         = 'products';
    protected $primaryKey    = 'id_product';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_category', 'name', 'slug', 'description', 'price', 'stock', 'status'];
    protected $useTimestamps = true;

    /**
     * Produk dengan nama kategori dan thumbnail (gambar utama), disaring sesuai $f:
     * q (nama), kategori (id), status. Dipakai bersama paginate().
     *
     * @param array{q?: string, kategori?: int|string, status?: string} $f
     */
    public function filtered(array $f): self
    {
        $this->select('products.*, categories.name AS category_name, categories.slug AS category_slug, product_images.image AS thumbnail')
            ->join('categories', 'categories.id_category = products.id_category')
            ->join('product_images', 'product_images.id_product = products.id_product AND product_images.is_primary = 1', 'left');

        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            // % _ ! di-escape supaya dibaca sebagai huruf biasa, bukan wildcard LIKE.
            $term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($q, 0, 100));
            $this->where('products.name LIKE ' . $this->db->escape('%' . $term . '%') . " ESCAPE '!'", null, false);
        }

        if (! empty($f['kategori']) && ctype_digit((string) $f['kategori'])) {
            $this->where('products.id_category', (int) $f['kategori']);
        }

        if (isset($f['status']) && array_key_exists($f['status'], self::STATUS)) {
            $this->where('products.status', $f['status']);
        }

        return $this->orderBy('products.created_at', 'DESC')->orderBy('products.id_product', 'DESC');
    }

    /**
     * Satu produk lengkap dengan nama kategorinya.
     */
    public function detail(int $id): ?array
    {
        return $this->select('products.*, categories.name AS category_name, categories.slug AS category_slug')
            ->join('categories', 'categories.id_category = products.id_category')
            ->where('products.id_product', $id)
            ->first();
    }

    /**
     * Ringkasan dashboard dalam satu kueri.
     */
    public function ringkasan(): array
    {
        return $this->db->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status = 'tersedia'), 0)       AS available,
                    COALESCE(SUM(status = 'tidak_tersedia'), 0) AS unavailable,
                    COALESCE(SUM(stock = 0), 0)                 AS empty,
                    COALESCE(SUM(stock BETWEEN 1 AND 5), 0)     AS low,
                    COALESCE(SUM(price * stock), 0)             AS value,
                    COALESCE(SUM(stock), 0)                     AS units
             FROM products"
        )->getRowArray();
    }
}
