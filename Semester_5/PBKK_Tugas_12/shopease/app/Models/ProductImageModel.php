<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductImageModel extends Model
{
    protected $table         = 'product_images';
    protected $primaryKey    = 'id_image';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_product', 'image', 'is_primary'];
    protected $useTimestamps = true;
    protected $updatedField  = '';

    public function forProduct(int $idProduct): array
    {
        return $this->where('id_product', $idProduct)
            ->orderBy('is_primary', 'DESC')->orderBy('id_image', 'ASC')
            ->findAll();
    }

    /**
     * Pastikan produk punya tepat satu gambar utama bila masih ada gambar.
     */
    public function ensurePrimary(int $idProduct): void
    {
        if ($this->where('id_product', $idProduct)->where('is_primary', 1)->countAllResults() > 0) {
            return;
        }
        $pertama = $this->where('id_product', $idProduct)->orderBy('id_image', 'ASC')->first();
        if ($pertama) {
            $this->update($pertama['id_image'], ['is_primary' => 1]);
        }
    }

    /**
     * Jadikan $image gambar utama dan lepas penanda dari gambar lain produk yang sama.
     */
    public function setPrimary(array $image): void
    {
        $this->builder()->where('id_product', $image['id_product'])->update(['is_primary' => 0]);
        $this->update($image['id_image'], ['is_primary' => 1]);
    }

    /**
     * Apakah berkas ini masih dipakai baris lain (data contoh memakai satu foto di beberapa produk).
     */
    public function fileDipakai(string $file): bool
    {
        return $this->where('image', $file)->countAllResults() > 0;
    }
}
