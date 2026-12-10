<?php

namespace App\Models\Traits;

/**
 * Slug dari nama. Bila sudah dipakai baris lain, tambahkan -2, -3, dan seterusnya.
 * $kecuali berisi ID baris yang sedang diubah supaya slugnya sendiri tidak dihitung bentrok.
 */
trait SlugUnik
{
    public function slugUnik(string $nama, ?int $kecuali = null): string
    {
        $dasar = url_title(convert_accented_characters($nama), '-', true) ?: 'item';
        $dasar = mb_substr($dasar, 0, 170);
        $slug  = $dasar;

        for ($n = 2; $this->slugDipakai($slug, $kecuali); $n++) {
            $slug = $dasar . '-' . $n;
        }

        return $slug;
    }

    private function slugDipakai(string $slug, ?int $kecuali): bool
    {
        $q = $this->builder()->where('slug', $slug);
        if ($kecuali !== null) {
            $q->where($this->primaryKey . ' !=', $kecuali);
        }

        return $q->countAllResults() > 0;
    }
}
