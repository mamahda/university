<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>Pindai tiket<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php if (! $events): ?>
  <div class="title-row"><div><h1>Pindai tiket</h1></div></div>
  <div class="empty">Anda belum ditugaskan ke acara mana pun.</div>
<?php else: $pct = $recap['issued'] ? $recap['used'] / $recap['issued'] : 0; ?>
<div class="title-row">
  <div><h1><?= esc($current['event_name']) ?></h1><p class="sub"><?= esc(tgl($current['event_date'])) ?> · <?= esc($current['venue']) ?></p></div>
  <form class="actions" method="get"><label class="sr" for="ev">Ganti acara</label>
    <select class="input" id="ev" name="event" onchange="this.form.submit()"><?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= $e['id'] == $current['id'] ? 'selected' : '' ?>><?= esc($e['event_name']) ?> (<?= date('d/m', strtotime($e['event_date'])) ?>)</option><?php endforeach ?></select>
    <noscript><button class="btn">Ganti</button></noscript></form>
</div>
<div class="grid top">
  <section class="panel" style="grid-column: span 7" aria-labelledby="h-scan">
    <header><h2 id="h-scan">Pindai QR</h2><button class="btn sm" type="button" id="cam">Nyalakan kamera</button></header>
    <div id="reader" hidden></div>
    <form id="manual" class="toolbar" style="margin-top:12px" method="post" action="<?= site_url('admin/checkin/validate') ?>">
      <?= csrf_field() ?><input type="hidden" name="event_id" value="<?= $current['id'] ?>">
      <label class="sr" for="tok">Token QR atau kode tiket</label>
      <input class="input" id="tok" name="token" autocomplete="off" required placeholder="Pindai dengan alat pindai, atau ketik kode tiket (TKT-…)" style="flex:1;min-width:220px">
      <button class="btn primary" type="submit">Periksa</button>
    </form>
    <div class="scan-result" id="result" aria-live="assertive" style="margin-top:12px"><b>Siap memindai</b><span>Arahkan QR ke kamera atau ketik kode tiket di atas.</span></div>
  </section>
  <section class="panel" style="grid-column: span 5" aria-labelledby="h-rec">
    <header><h2 id="h-rec">Kehadiran</h2></header>
    <p class="big-num num"><span id="used"><?= $recap['used'] ?></span> <small>dari <span id="issued"><?= $recap['issued'] ?></span> pemegang tiket sudah masuk</small></p>
    <div class="progress" role="img" id="bar" aria-label="<?= round($pct * 100) ?>% hadir"><span style="width:<?= round($pct * 100, 1) ?>%"></span></div>
    <h3 style="font-size:14px;margin:20px 0 4px">Pindaian terakhir</h3>
    <div class="rows" id="log">
      <?php if (! $log): ?><p class="meta" style="padding:10px 0">Belum ada pindaian untuk acara ini.</p><?php endif ?>
      <?php foreach ($log as $l): ?>
        <div class="row"><span style="flex:1"><?= esc($l['attendee_name']) ?><span class="meta" style="display:block"><?= esc($l['ticket_code']) ?> · <?= esc($l['officer']) ?></span></span><span style="text-align:right"><?= $l['status'] === 'Success' ? status_pill('Used') : '<span class="pill neg">' . esc($l['status']) . '</span>' ?><span class="meta num" style="display:block"><?= date('H:i:s', strtotime($l['checkin_time'])) ?></span></span></div>
      <?php endforeach ?>
    </div>
  </section>
</div>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js" defer></script>
<script>
(() => {
  const form = document.getElementById('manual');
  if (!form) return;
  const result = document.getElementById('result'), log = document.getElementById('log');
  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  const titles = { Success: 'Boleh masuk', AlreadyUsed: 'Tiket sudah dipakai', Unknown: 'QR tidak dikenal', WrongEvent: 'Acara berbeda', Unpaid: 'Belum lunas', Cancelled: 'Tiket dibatalkan', Forbidden: 'Bukan acara Anda' };
  let busy = false, last = '', lastAt = 0;
  const check = async (token, fromCam = false) => {
    if (busy || !token) return;
    if (fromCam && token === last && Date.now() - lastAt < 3000) return; // kamera membaca QR yang sama berkali-kali
    busy = true; last = token; lastAt = Date.now();
    const fd = new FormData(form); fd.set('token', token);
    try {
      const r = await fetch(form.action, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      const d = await r.json();
      form.querySelector('[name=csrf_test_name]').value = d.csrf;
      result.className = 'scan-result ' + (d.ok ? 'ok' : 'bad');
      result.innerHTML = `<b>${esc(titles[d.code] || d.code)}</b><span>${esc(d.message)}</span>` + (d.ticket ? `<span>${esc(d.ticket.ticket_code)} · ${esc(d.ticket.ticket_name)} · ${esc(d.ticket.booking_code)}</span>` : '');
      document.getElementById('used').textContent = d.recap.used;
      document.getElementById('issued').textContent = d.recap.issued;
      document.querySelector('#bar span').style.width = (d.recap.issued ? d.recap.used / d.recap.issued * 100 : 0) + '%';
      if (d.ticket) {
        const row = document.createElement('div'); row.className = 'row';
        row.innerHTML = `<span style="flex:1">${esc(d.ticket.attendee_name)}<span class="meta" style="display:block">${esc(d.ticket.ticket_code)}</span></span><span class="pill ${d.ok ? '' : 'neg'}">${d.ok ? 'Sudah masuk' : esc(d.code)}</span>`;
        log.prepend(row);
      }
    } catch (e) {
      result.className = 'scan-result bad'; result.innerHTML = '<b>Gagal menghubungi server</b><span>Periksa koneksi lalu coba lagi.</span>';
    } finally { busy = false; }
  };
  form.addEventListener('submit', (e) => { e.preventDefault(); const t = form.token.value.trim(); form.token.value = ''; check(t); form.token.focus(); });
  let cam = null;
  document.getElementById('cam').addEventListener('click', async (e) => {
    const reader = document.getElementById('reader');
    if (cam) { await cam.stop(); cam = null; reader.hidden = true; e.target.textContent = 'Nyalakan kamera'; return; }
    if (!window.Html5Qrcode) { result.className = 'scan-result bad'; result.innerHTML = '<b>Kamera belum siap</b><span>Pustaka pemindai belum termuat. Ketik kode tiket.</span>'; return; }
    reader.hidden = false;
    cam = new Html5Qrcode('reader');
    try {
      await cam.start({ facingMode: 'environment' }, { fps: 10, qrbox: 240 }, (text) => check(text, true));
      e.target.textContent = 'Matikan kamera';
    } catch (err) {
      reader.hidden = true; cam = null;
      result.className = 'scan-result bad'; result.innerHTML = '<b>Kamera tidak bisa dibuka</b><span>Izinkan akses kamera (butuh HTTPS atau localhost), atau ketik kode tiket.</span>';
    }
  });
})();
</script>
<?= $this->endSection() ?>
