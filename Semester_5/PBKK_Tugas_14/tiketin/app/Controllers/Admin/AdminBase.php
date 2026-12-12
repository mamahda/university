<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

/** Dasar controller portal pengelola: organizer hanya melihat data acaranya sendiri. */
abstract class AdminBase extends BaseController
{
    protected function isOrganizer(): bool
    {
        return me('role') === 'organizer';
    }

    /** Batasi query ke acara milik organizer. $alias = alias tabel events di query. */
    protected function scope($builder, string $alias = 'e')
    {
        if ($this->isOrganizer()) {
            $builder->where("{$alias}.organizer_id", me('id'));
        }

        return $builder;
    }

    /** Acara yang boleh dikelola user ini, atau 404. */
    protected function ownEvent(int $id): array
    {
        $b = $this->db->table('events e')->where(['e.id' => $id, 'e.deleted_at' => null]);

        return $this->scope($b)->get()->getRowArray() ?? $this->notFound('Acara tidak ditemukan.');
    }

    protected function eventOptions(): array
    {
        return $this->scope($this->db->table('events e')->select('e.id, e.event_name')->where('e.deleted_at', null)->orderBy('e.event_date', 'DESC'))
            ->get()->getResultArray();
    }
}
