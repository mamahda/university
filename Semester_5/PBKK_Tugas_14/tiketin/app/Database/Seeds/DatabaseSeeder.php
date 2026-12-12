<?php

namespace App\Database\Seeds;

use App\Services\BookingService;
use App\Services\PaymentService;
use CodeIgniter\Database\Seeder;

/**
 * Data contoh: 4 akun demo (password123), 5 kategori, 9 acara di Surabaya dengan tanggal relatif hari ini,
 * dan transaksi 14 hari terakhir yang dibuat lewat service yang sama dengan aplikasi (stok dan tiket konsisten).
 */
class DatabaseSeeder extends Seeder
{
    public function run()
    {
        helper('tiketin');
        mt_srand(14);
        $db  = $this->db;
        $now = date('Y-m-d H:i:s');
        $day = static fn (int $d) => date('Y-m-d', strtotime("{$d} days"));

        foreach (['app_name' => 'TIKETIN', 'admin_fee' => '5000', 'booking_timeout' => '15', 'require_approval' => '0', 'support_email' => 'bantuan@tiketin.test'] as $k => $v) {
            $db->table('settings')->replace(['key' => $k, 'value' => $v]);
        }

        $roles = ['admin' => 'Akses penuh', 'organizer' => 'Mengelola acara sendiri', 'officer' => 'Validasi QR di lokasi', 'customer' => 'Membeli tiket'];
        foreach ($roles as $name => $desc) {
            $db->table('roles')->insert(['role_name' => $name, 'description' => $desc]);
        }
        $roleId = array_column($db->table('roles')->get()->getResultArray(), 'id', 'role_name');

        $pw    = password_hash('password123', PASSWORD_DEFAULT);
        $users = [
            ['admin', 'Dewi Kartikasari', 'admin@tiketin.test', '081230000001'],
            ['organizer', 'Bagus Prasetyo', 'organizer@tiketin.test', '081230000002'],
            ['organizer', 'Sanggar Omah Kendeng', 'kendeng@tiketin.test', '081230000005'],
            ['officer', 'Fajar Nugroho', 'officer@tiketin.test', '081230000003'],
            ['officer', 'Lestari Wulandari', 'lestari@tiketin.test', '081230000006'],
            ['customer', 'Rina Aprilia', 'customer@tiketin.test', '081230000004'],
        ];
        foreach (['Ahmad Fauzi', 'Siti Rahmawati', 'Yoga Pratama', 'Nadia Putri', 'Rizky Hidayat', 'Ayu Lestari', 'Dimas Saputra', 'Intan Permata', 'Galih Ramadhan', 'Maya Anggraini'] as $i => $n) {
            $users[] = ['customer', $n, strtolower(explode(' ', $n)[0]) . $i . '@mail.test', '0812' . str_pad((string) (55500000 + $i * 7919), 8, '0')];
        }
        $uid = [];
        foreach ($users as [$role, $name, $email, $phone]) {
            $db->table('users')->insert(['role_id' => $roleId[$role], 'name' => $name, 'email' => $email, 'password' => $pw, 'phone' => $phone, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);
            $uid[$email] = $db->insertID();
        }
        $customers = array_values(array_filter($users, static fn ($u) => $u[0] === 'customer'));

        $cats = ['Seminar & Workshop' => 'Seminar, kelas, dan lokakarya', 'Konser & Pertunjukan' => 'Musik, teater, tari', 'Pendidikan' => 'Kegiatan kampus dan sekolah',
            'Festival & Pameran' => 'Festival, bazar, pameran', 'Komunitas' => 'Kegiatan komunitas dan olahraga'];
        foreach ($cats as $n => $d) {
            $db->table('event_categories')->insert(['category_name' => $n, 'description' => $d, 'created_at' => $now, 'updated_at' => $now]);
        }
        $cat = array_column($db->table('event_categories')->get()->getResultArray(), 'id', 'category_name');

        $org = $uid['organizer@tiketin.test'];
        // [nama, kategori, hari dari sekarang, mulai, selesai, tempat, alamat, poster, organizer, tiket[nama, harga, kuota, maks], deskripsi]
        $events = [
            ['Malam Jazz Tunjungan', 'Konser & Pertunjukan', 12, '19:00', '22:30', 'Balai Pemuda Surabaya', 'Jl. Gubernur Suryo No. 15', 'jazz', $org,
                [['Festival (berdiri)', 150000, 120, 5], ['VIP (duduk, baris depan)', 350000, 20, 4]],
                'Tiga band jazz Surabaya dan satu penyanyi tamu memainkan standar dan lagu daerah aransemen baru. Pintu dibuka 18.00.'],
            ['Seminar Nasional AI untuk Kampus', 'Seminar & Workshop', 9, '08:30', '15:00', 'Auditorium Research Center ITS', 'Kampus ITS Sukolilo', 'seminar', $org,
                [['Mahasiswa', 25000, 60, 2], ['Umum', 50000, 80, 5]],
                'Empat pembicara membahas pemakaian AI generatif di pengajaran, riset, dan layanan akademik. Termasuk makan siang dan sertifikat.'],
            ['Workshop Batik Tulis Pemula', 'Seminar & Workshop', 15, '09:00', '13:00', 'Rumah Batik Kenjeran', 'Jl. Pantai Kenjeran No. 41', 'batik', $org,
                [['Peserta (bahan termasuk)', 185000, 14, 2]],
                'Belajar mencanting dari nol: pola, malam, pewarnaan colet. Setiap peserta membawa pulang satu kain 50 x 50 cm.'],
            ['Gamelan Kontemporer: Bunyi Kendeng', 'Konser & Pertunjukan', 20, '19:30', '21:30', 'Gedung Cak Durasim', 'Jl. Genteng Kali No. 85', 'gamelan', $uid['kendeng@tiketin.test'],
                [['Reguler', 75000, 90, 6], ['Depan panggung', 125000, 18, 4]],
                'Gamelan Jawa dengan vokal anak-anak sanggar, membawakan karya baru tentang tanah dan air Pegunungan Kendeng.'],
            ['Pameran Foto Kota yang Menunggu', 'Festival & Pameran', 6, '10:00', '20:00', 'Galeri Dewan Kesenian Surabaya', 'Kompleks Balai Pemuda', 'pameran', $org,
                [['Tiket masuk', 15000, 150, 10]],
                'Enam puluh foto jalanan Surabaya karya fotografer muda. Tiket berlaku satu kali masuk pada tanggal acara.'],
            ['Festival Kuliner Nusantara', 'Festival & Pameran', 27, '16:00', '23:00', 'Lapangan Grand City', 'Jl. Walikota Mustajab No. 1', 'kuliner', $uid['admin@tiketin.test'],
                [['Tiket masuk', 20000, 800, 10], ['Paket cicip 5 kupon', 75000, 60, 4]],
                'Lebih dari 80 lapak dari Sabang sampai Merauke, panggung musik akustik, dan kelas masak singkat tiap jam.'],
            ['Lari Pagi 10K Kenjeran', 'Komunitas', 34, '05:30', '09:00', 'Pantai Kenjeran Lama', 'Jl. Pantai Kenjeran', 'lari', $org,
                [['5K', 120000, 150, 5], ['10K', 175000, 200, 5]],
                'Rute pesisir yang rata, cocok untuk lari pertama Anda. Termasuk kaus, medali, dan air minum tiap 2,5 km.'],
            ['Kelas Fotografi Ponsel', 'Pendidikan', 41, '13:00', '16:00', 'Perpustakaan Bank Indonesia', 'Jl. Taman Mayangkara No. 6', null, $org,
                [['Peserta', 60000, 40, 2]], 'Draf: menunggu konfirmasi pemateri.'],
        ];

        $evId = [];
        foreach ($events as [$name, $c, $d, $start, $end, $venue, $addr, $poster, $owner, $tickets, $desc]) {
            $db->table('events')->insert([
                'organizer_id' => $owner, 'category_id' => $cat[$c], 'event_name' => $name, 'slug' => url_title($name, '-', true),
                'description' => $desc, 'poster' => $poster ? "img/events/{$poster}.jpg" : null, 'event_date' => $day($d),
                'start_time' => $start, 'end_time' => $end, 'venue' => $venue, 'address' => $addr, 'city' => 'Surabaya',
                'status' => $poster ? 'published' : 'draft', 'created_at' => date('Y-m-d H:i:s', strtotime('-20 days')), 'updated_at' => $now,
            ]);
            $evId[$name] = $id = $db->insertID();
            foreach ($tickets as [$tn, $price, $quota, $max]) {
                $db->table('ticket_categories')->insert([
                    'event_id' => $id, 'ticket_name' => $tn, 'price' => $price, 'quota' => $quota, 'max_per_order' => $max,
                    'sale_start' => date('Y-m-d H:i:s', strtotime('-20 days')), 'sale_end' => $day($d) . ' ' . $start . ':00',
                    'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        // Acara yang sudah lewat: dibuat dulu dengan tanggal depan, dijual, lalu tanggalnya dimundurkan.
        $db->table('events')->insert([
            'organizer_id' => $org, 'category_id' => $cat['Seminar & Workshop'], 'event_name' => 'Seminar Karier Teknologi 2026',
            'slug' => 'seminar-karier-teknologi-2026', 'description' => 'Bincang karier bersama alumni di perusahaan teknologi.',
            'poster' => 'img/events/seminar.jpg', 'event_date' => $day(5), 'start_time' => '09:00', 'end_time' => '12:00',
            'venue' => 'Teater A Universitas Airlangga', 'address' => 'Kampus C Mulyorejo', 'city' => 'Surabaya', 'status' => 'published',
            'created_at' => date('Y-m-d H:i:s', strtotime('-30 days')), 'updated_at' => $now,
        ]);
        $past = $db->insertID();
        $db->table('ticket_categories')->insert(['event_id' => $past, 'ticket_name' => 'Umum', 'price' => 30000, 'quota' => 40, 'max_per_order' => 3, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);

        foreach ([$evId['Malam Jazz Tunjungan'], $evId['Seminar Nasional AI untuk Kampus'], $past] as $e) {
            $db->table('event_officers')->insert(['event_id' => $e, 'officer_id' => $uid['officer@tiketin.test'], 'assigned_at' => $now]);
        }
        $db->table('event_officers')->insert(['event_id' => $evId['Gamelan Kontemporer: Bunyi Kendeng'], 'officer_id' => $uid['lestari@tiketin.test'], 'assigned_at' => $now]);

        // Transaksi: tiap hari dalam 14 hari terakhir, beberapa pesanan lunas.
        $bookingSvc = new BookingService();
        $paySvc     = new PaymentService();
        $saleable   = array_merge([$past], array_values(array_slice($evId, 0, 7)));
        $weights    = [$past => 5, $evId['Malam Jazz Tunjungan'] => 6, $evId['Seminar Nasional AI untuk Kampus'] => 5, $evId['Workshop Batik Tulis Pemula'] => 2,
            $evId['Gamelan Kontemporer: Bunyi Kendeng'] => 3, $evId['Pameran Foto Kota yang Menunggu'] => 3, $evId['Festival Kuliner Nusantara'] => 4, $evId['Lari Pagi 10K Kenjeran'] => 3];
        $pool = [];
        foreach ($weights as $e => $w) {
            $pool = array_merge($pool, array_fill(0, $w, $e));
        }
        $methods = array_keys(PaymentService::METHODS);

        for ($d = 13; $d >= 0; $d--) {
            $n = 4 + mt_rand(0, 4) + (int) round((13 - $d) / 3); // penjualan naik mendekati hari-H
            for ($i = 0; $i < $n; $i++) {
                $e = $pool[mt_rand(0, count($pool) - 1)];
                if ($e === $past && $d < 4) {
                    continue; // acara ini berlangsung 3 hari lalu
                }
                $tcs = $db->table('ticket_categories')->where('event_id', $e)->get()->getResultArray();
                $tc  = $tcs[mt_rand(0, count($tcs) - 1)];
                $c   = $customers[mt_rand(0, count($customers) - 1)];
                $qty = mt_rand(1, min(3, (int) $tc['max_per_order']));
                try {
                    $code = $bookingSvc->create($uid[$c[2]], $e, [$tc['id'] => $qty], ['name' => $c[1], 'email' => $c[2], 'phone' => $c[3]]);
                } catch (\RuntimeException) {
                    continue;
                }
                $b = $db->table('bookings')->where('booking_code', $code)->get()->getRowArray();
                $p = $paySvc->create($b, $methods[mt_rand(0, 3)]);
                $paySvc->markPaid((int) $p['id']);
                $at = date('Y-m-d H:i:s', strtotime("-{$d} days " . mt_rand(8, 21) . ':' . str_pad((string) mt_rand(0, 59), 2, '0', STR_PAD_LEFT)));
                if (strtotime($at) > time()) {
                    $at = date('Y-m-d H:i:s', time() - mt_rand(60, 3000));
                }
                $db->table('bookings')->where('id', $b['id'])->update(['booking_date' => $at, 'created_at' => $at, 'updated_at' => $at, 'expired_at' => date('Y-m-d H:i:s', strtotime($at) + 900)]);
                $db->table('payments')->where('id', $p['id'])->update(['created_at' => $at, 'paid_at' => date('Y-m-d H:i:s', strtotime($at) + mt_rand(60, 600))]);
                $db->query('UPDATE e_tickets t JOIN booking_items bi ON bi.id = t.booking_item_id SET t.issued_at = ? WHERE bi.booking_id = ?', [$at, $b['id']]);
            }
        }

        // Booking yang masih menunggu bayar (satu milik akun demo customer) dan yang kedaluwarsa.
        $jazzTc = $db->table('ticket_categories')->where('event_id', $evId['Malam Jazz Tunjungan'])->orderBy('price')->get()->getResultArray();
        $bookingSvc->create($uid['customer@tiketin.test'], $evId['Malam Jazz Tunjungan'], [$jazzTc[0]['id'] => 2], ['name' => 'Rina Aprilia', 'email' => 'customer@tiketin.test', 'phone' => '081230000004'], [$jazzTc[0]['id'] => ['Rina Aprilia', 'Bayu Aji']]);
        foreach ([2, 5] as $k) {
            $c = $customers[$k];
            $code = $bookingSvc->create($uid[$c[2]], $evId['Festival Kuliner Nusantara'], [$db->table('ticket_categories')->where('event_id', $evId['Festival Kuliner Nusantara'])->get()->getRow('id') => 2], ['name' => $c[1], 'email' => $c[2], 'phone' => $c[3]]);
            $db->table('bookings')->where('booking_code', $code)->update(['booking_date' => date('Y-m-d H:i:s', strtotime('-2 days')), 'expired_at' => date('Y-m-d H:i:s', strtotime('-2 days +15 minutes'))]);
        }
        $bookingSvc->expireStale();

        // Acara lewat: mundurkan tanggal dan isi kehadiran (sekitar 80% tiket check-in).
        $db->table('events')->where('id', $past)->update(['event_date' => $day(-3)]);
        $tickets = $db->query('SELECT t.id FROM e_tickets t JOIN booking_items bi ON bi.id = t.booking_item_id JOIN bookings b ON b.id = bi.booking_id WHERE b.event_id = ?', [$past])->getResultArray();
        foreach ($tickets as $i => $t) {
            if ($i % 5 === 4) {
                continue;
            }
            $at = $day(-3) . ' 08:' . str_pad((string) (15 + $i % 40), 2, '0', STR_PAD_LEFT) . ':00';
            $db->table('e_tickets')->where('id', $t['id'])->update(['status' => 'Used']);
            $db->table('check_ins')->insert(['e_ticket_id' => $t['id'], 'officer_id' => $uid['officer@tiketin.test'], 'checkin_time' => $at, 'status' => 'Success']);
        }

        // Akun demo customer: pastikan punya satu tiket lunas untuk Seminar AI.
        $aiTc = $db->table('ticket_categories')->where('event_id', $evId['Seminar Nasional AI untuk Kampus'])->orderBy('price')->get()->getRowArray();
        $code = $bookingSvc->create($uid['customer@tiketin.test'], $evId['Seminar Nasional AI untuk Kampus'], [$aiTc['id'] => 1], ['name' => 'Rina Aprilia', 'email' => 'customer@tiketin.test', 'phone' => '081230000004']);
        $b    = $db->table('bookings')->where('booking_code', $code)->get()->getRowArray();
        $paySvc->markPaid((int) $paySvc->create($b, 'qris')['id']);

        echo "Seed selesai.\n";
    }
}
