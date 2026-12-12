<html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;color:#2a1d17;margin:0}
.w{border:2px solid #2a1d17;padding:24px}
h1{font-size:30px;margin:0;letter-spacing:-1px}
.m{color:#6b5b51;font-size:12px}
.qr{text-align:center;margin:18px 0}
.code{font-size:20px;font-weight:bold;letter-spacing:2px;text-align:center}
td{padding:3px 0;font-size:13px;vertical-align:top}
.cut{border-top:2px dashed #6b5b51;margin:18px 0}
</style></head><body><div class="w">
<h1>TIKETIN</h1><p class="m">E-ticket · tunjukkan QR ini di pintu masuk</p>
<div class="cut"></div>
<p style="font-size:18px;font-weight:bold;margin:0 0 8px"><?= esc($t['event_name']) ?></p>
<table>
<tr><td width="110">Tanggal</td><td><?= esc(tgl($t['event_date'])) ?>, <?= jam($t['start_time']) ?> WIB</td></tr>
<tr><td>Tempat</td><td><?= esc($t['venue']) ?></td></tr>
<tr><td>Kategori</td><td><?= esc($t['ticket_name']) ?></td></tr>
<tr><td>Atas nama</td><td><b><?= esc($t['attendee_name']) ?></b></td></tr>
<tr><td>Booking</td><td><?= esc($t['booking_code']) ?></td></tr>
</table>
<div class="qr"><img src="<?= qr_svg($t['qr_token'], 260, true) ?>" width="230" height="230"></div>
<p class="code"><?= esc($t['ticket_code']) ?></p>
<p class="m" style="text-align:center">QR hanya berlaku untuk satu kali masuk. Status saat dicetak: <?= esc($t['status']) ?>.</p>
</div></body></html>
