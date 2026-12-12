# Tugas 14 PBKK: TIKETIN (CodeIgniter 4)

Aplikasi pemesanan tiket acara: cari acara, pesan, bayar lewat gateway sandbox, dapat e-ticket ber-QR, dan dipindai petugas di pintu masuk. Portal pengelola untuk admin, penyelenggara, dan petugas.

## Menjalankan

```bash
cp tiketin/.env.example tiketin/.env   # sekali saja; .env tidak ikut git
docker compose up -d --build       # web http://localhost:8014, MariaDB di port 3308
docker compose down -v && docker compose up -d   # reset ke data awal
```

Kontainer web menunggu database, menjalankan `php spark migrate --all`, lalu `php spark db:seed DatabaseSeeder` jika tabel `users` masih kosong.

Akun demo (password `password123`): `admin@tiketin.test`, `organizer@tiketin.test`, `officer@tiketin.test`, `lestari@tiketin.test` (petugas acara gamelan), `customer@tiketin.test`.

## Perintah

```bash
docker compose exec web vendor/bin/phpunit --no-coverage   # 10 tes, database tiketin_test
docker compose exec web php spark tiketin:expire           # kedaluwarsakan booking yang lewat batas bayar
docker compose exec web php spark routes
```

Callback gateway (HMAC-SHA256 atas body, rahasia di `.env` `TIKETIN_WEBHOOK_SECRET`):

```bash
BODY='{"gateway_event_id":"EVT-1","payment_reference":"PAY-...","status":"paid","amount":155000}'
SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "$TIKETIN_WEBHOOK_SECRET" | sed 's/.* //')
curl -X POST http://localhost:8014/webhooks/payment -H "X-Signature: $SIG" -d "$BODY"
```

## Struktur

- `tiketin/app/Services`: `BookingService` (reservasi stok dengan `SELECT ... FOR UPDATE`, kedaluwarsa), `PaymentService` (callback bertanda tangan, idempoten, cek nominal, terbitkan e-ticket), `CheckinService` (validasi QR, `UPDATE ... WHERE status = 'Valid'`), `ReportService`.
- `tiketin/app/Controllers`: `Home`, `Auth`, `Customer`, `Webhook`, dan `Admin/*`.
- `tiketin/app/Filters`: `auth` dan `role:<peran,...>`.
- `tiketin/app/Database`: migrasi 14 tabel dan seeder.
- `screenshots/`: tangkapan layar untuk laporan.

Foto acara diambil dari Wikimedia Commons (lisensi CC BY / CC BY-SA / domain publik); daftar kreditnya ada di `tiketin/public/img/events/credits.json` dan di footer beranda.
