<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bukti transaksi <?= esc($b['booking_code']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Chivo:wght@400;700;900&display=swap" rel="stylesheet">
<style>
body{margin:0;background:#e5e1d8;color:#2a1d17;font:16px/1.5 Chivo,system-ui,sans-serif}
.r{max-width:560px;margin:32px auto;background:#fff;padding:32px}
h1{font:900 40px/0.9 Chivo;letter-spacing:-.05em;text-transform:uppercase;margin:0 0 4px}
table{width:100%;border-collapse:collapse;margin-top:20px;font-variant-numeric:tabular-nums}
td{padding:8px 0;border-bottom:1px solid #ebe7e0}td:last-child{text-align:right}
tr.t td{font-weight:700;border-bottom:0;font-size:18px}
.m{color:#6b5b51}.p{margin-top:24px;display:flex;gap:12px}
button,a.b{font:700 15px Chivo;padding:10px 16px;border:0;background:#2a1d17;color:#fff;cursor:pointer;text-decoration:none}
a.b{background:#dad5ca;color:#2a1d17}
@media print{.p{display:none}body{background:#fff}.r{margin:0}}
</style></head><body>
<main class="r">
  <h1>Tiketin</h1>
  <p class="m">Bukti transaksi · <?= esc($b['booking_code']) ?></p>
  <p style="margin-top:16px"><b><?= esc($b['event_name']) ?></b><br><?= esc(tgl($b['event_date'])) ?>, <?= jam($b['start_time']) ?> WIB · <?= esc($b['venue']) ?></p>
  <table>
    <?php foreach ($items as $it): ?><tr><td><?= esc($it['ticket_name']) ?> × <?= (int) $it['quantity'] ?> @ <?= rupiah($it['unit_price']) ?></td><td><?= rupiah($it['subtotal']) ?></td></tr><?php endforeach ?>
    <tr><td>Biaya layanan</td><td><?= rupiah($b['admin_fee']) ?></td></tr>
    <tr class="t"><td>Total dibayar</td><td><?= rupiah($b['total_amount']) ?></td></tr>
  </table>
  <p class="m" style="margin-top:16px">Pemesan: <?= esc($b['buyer_name']) ?> (<?= esc($b['buyer_email']) ?>)<br>
  Referensi: <?= esc($p['payment_reference'] ?? '—') ?> · <?= esc(\App\Services\PaymentService::METHODS[$p['payment_method'] ?? ''] ?? '') ?><br>
  Dibayar: <?= esc(tgl($p['paid_at'] ?? null, true)) ?> WIB</p>
  <div class="p"><button onclick="print()">Cetak</button><a class="b" href="<?= site_url('my/bookings/' . $b['booking_code']) ?>">Kembali</a></div>
</main>
</body></html>
