<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Services\BookingService;

class Home extends BaseController
{
    public function index()
    {
        (new BookingService())->expireStale();
        $events = (new EventModel())->catalog()->limit(6)->get()->getResultArray();

        return view('public/home', [
            'events'     => $events,
            'categories' => $this->db->table('event_categories')->where('deleted_at', null)->get()->getResultArray(),
        ]);
    }

    public function events()
    {
        $f       = $this->request->getGet(['q', 'category', 'from', 'to', 'sort']);
        $perPage = 9;
        $page    = max(1, (int) $this->request->getGet('page'));
        $b       = (new EventModel())->catalog($f);
        $total   = (clone $b)->countAllResults(false);
        $events  = $b->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();

        return view('public/events', [
            'events'     => $events,
            'f'          => $f,
            'total'      => $total,
            'page'       => $page,
            'pages'      => (int) ceil($total / $perPage),
            'categories' => $this->db->table('event_categories')->where('deleted_at', null)->get()->getResultArray(),
        ]);
    }

    public function show(string $slug)
    {
        $event = $this->db->table('events e')->select('e.*, c.category_name, u.name AS organizer')
            ->join('event_categories c', 'c.id = e.category_id')->join('users u', 'u.id = e.organizer_id')
            ->where(['e.slug' => $slug, 'e.deleted_at' => null])->whereIn('e.status', ['published', 'archived'])
            ->get()->getRowArray() ?? $this->notFound('Acara tidak ditemukan.');

        $tickets = $this->db->table('ticket_categories')->where(['event_id' => $event['id'], 'deleted_at' => null])
            ->where('status', 'active')->orderBy('price')->get()->getResultArray();

        $others = (new EventModel())->catalog()->where('e.id !=', $event['id'])->limit(3)->get()->getResultArray();

        return view('public/event', ['e' => $event, 'tickets' => $tickets, 'others' => $others, 'past' => $event['event_date'] < date('Y-m-d')]);
    }
}
