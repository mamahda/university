<?php

namespace App\Models;

use App\Models\Traits\SlugUnik;
use CodeIgniter\Model;

class CategoryModel extends Model
{
    use SlugUnik;

    protected $table         = 'categories';
    protected $primaryKey    = 'id_category';
    protected $returnType    = 'array';
    protected $allowedFields = ['name', 'slug', 'description'];
    protected $useTimestamps = true;

    /**
     * Semua kategori beserta jumlah produknya. LEFT JOIN supaya kategori kosong tetap muncul dengan 0.
     */
    public function withCounts(): array
    {
        return $this->select('categories.*, COUNT(products.id_product) AS total_products')
            ->join('products', 'products.id_category = categories.id_category', 'left')
            ->groupBy('categories.id_category')
            ->orderBy('categories.name', 'ASC')
            ->findAll();
    }
}
