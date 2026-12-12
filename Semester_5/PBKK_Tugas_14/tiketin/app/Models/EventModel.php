<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table          = 'events';
    protected $returnType     = 'array';
    protected $allowedFields  = ['organizer_id', 'category_id', 'event_name', 'slug', 'description', 'poster', 'event_date', 'start_time', 'end_time', 'venue', 'address', 'city', 'status'];
    protected $useTimestamps  = true;
    protected $useSoftDeletes = true;

    /** Acara tayang yang belum lewat, dengan harga termurah dan sisa tiket. */
    public function catalog(array $f = [])
    {
        $b = $this->db->table('events e')
            ->select('e.*, c.category_name, MIN(tc.price) AS min_price, SUM(GREATEST(tc.quota - tc.reserved_qty - tc.sold_qty, 0)) AS stock, SUM(tc.quota) AS quota')
            ->join('event_categories c', 'c.id = e.category_id')
            ->join('ticket_categories tc', "tc.event_id = e.id AND tc.deleted_at IS NULL AND tc.status = 'active'", 'left')
            ->where(['e.status' => 'published', 'e.deleted_at' => null])
            ->where('e.event_date >=', date('Y-m-d'))
            ->groupBy('e.id');

        if (! empty($f['q'])) {
            $b->groupStart()->like('e.event_name', $f['q'])->orLike('e.venue', $f['q'])->orLike('e.city', $f['q'])->groupEnd();
        }
        if (! empty($f['category'])) {
            $b->where('e.category_id', (int) $f['category']);
        }
        if (! empty($f['from'])) {
            $b->where('e.event_date >=', $f['from']);
        }
        if (! empty($f['to'])) {
            $b->where('e.event_date <=', $f['to']);
        }
        match ($f['sort'] ?? 'date') {
            'price'  => $b->orderBy('min_price', 'ASC'),
            'newest' => $b->orderBy('e.created_at', 'DESC'),
            default  => $b->orderBy('e.event_date', 'ASC')->orderBy('e.start_time', 'ASC'),
        };

        return $b;
    }
}
