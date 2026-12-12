<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>Checkout<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $errs = session('errors') ?? []; ?>
<div class="crumb"><a href="<?= site_url('events/' . $e['slug']) ?>"><?= esc($e['event_name']) ?></a><span>/</span><span>Checkout</span></div>
<div class="title-row"><div><h1>Data pemesan dan peserta</h1><p class="sub"><?= esc(tgl($e['event_date'])) ?>, <?= jam($e['start_time']) ?> WIB · <?= esc($e['venue']) ?>. Tiket ditahan <?= (int) setting('booking_timeout', 15) ?> menit setelah Anda menekan Pesan.</p></div></div>

<form method="post" action="<?= site_url('my/bookings') ?>" id="checkout">
  <?= csrf_field() ?>
  <input type="hidden" name="event_id" value="<?= $e['id'] ?>">
  <div class="grid top">
    <div style="grid-column: span 8; display:grid; gap: var(--gap)">
      <section class="panel" aria-labelledby="h-t">
        <header><h2 id="h-t">Tiket</h2></header>
        <div class="table-wrap"><table>
          <thead><tr><th>Kategori</th><th class="n">Harga</th><th class="n">Sisa</th><th class="n">Jumlah</th></tr></thead>
          <tbody>
            <?php foreach ($tickets as $t): $block = \App\Services\BookingService::saleBlock($t); $max = min(stock_left($t), (int) $t['max_per_order']); ?>
              <tr>
                <td><span class="id"><?= esc($t['ticket_name']) ?></span><span class="meta-line"><?= $block ? esc($block) : 'Maks. ' . (int) $t['max_per_order'] . ' per pesanan' ?></span></td>
                <td class="n num"><?= rupiah($t['price']) ?></td>
                <td class="n num"><?= stock_left($t) ?></td>
                <td class="n">
                  <?php if ($block): ?>—<?php else: ?>
                  <label class="sr" for="q<?= $t['id'] ?>">Jumlah <?= esc($t['ticket_name']) ?></label>
                  <select class="input num" id="q<?= $t['id'] ?>" name="qty[<?= $t['id'] ?>]" data-price="<?= (float) $t['price'] ?>" data-tc="<?= $t['id'] ?>" data-name="<?= esc($t['ticket_name']) ?>" style="width:84px">
                    <?php $sel = (int) (old('qty')[$t['id']] ?? $pre[$t['id']] ?? 0); for ($i = 0; $i <= $max; $i++): ?><option <?= $i === $sel ? 'selected' : '' ?>><?= $i ?></option><?php endfor ?>
                  </select>
                  <?php endif ?>
                </td>
              </tr>
            <?php endforeach ?>
          </tbody>
        </table></div>
      </section>

      <section class="panel" aria-labelledby="h-b">
        <header><h2 id="h-b">Pemesan</h2></header>
        <div class="form-grid">
          <div class="field full"><label for="bn">Nama lengkap</label><input class="input" id="bn" name="buyer_name" required value="<?= esc(old('buyer_name', $user['name'])) ?>"><?php if (isset($errs['buyer_name'])): ?><span class="err"><?= esc($errs['buyer_name']) ?></span><?php endif ?></div>
          <div class="field"><label for="be">Email</label><input class="input" id="be" type="email" name="buyer_email" required value="<?= esc(old('buyer_email', $user['email'])) ?>"><span class="hint">E-ticket dikirim ke email ini dan tersimpan di akun.</span></div>
          <div class="field"><label for="bp">Nomor HP</label><input class="input" id="bp" type="tel" name="buyer_phone" required value="<?= esc(old('buyer_phone', $user['phone'])) ?>"><?php if (isset($errs['buyer_phone'])): ?><span class="err"><?= esc($errs['buyer_phone']) ?></span><?php endif ?></div>
        </div>
      </section>

      <section class="panel" aria-labelledby="h-a">
        <header><h2 id="h-a">Nama di tiket</h2><span class="meta">Kosongkan untuk memakai nama pemesan</span></header>
        <div id="attendees" class="form-grid"><p class="empty full">Pilih jumlah tiket dulu.</p></div>
      </section>
    </div>

    <aside class="panel" style="grid-column: span 4; position: sticky; top: 16px" aria-labelledby="h-s">
      <header><h2 id="h-s">Ringkasan</h2></header>
      <div class="rows money-rows">
        <div class="row"><span id="s-count">0 tiket</span><span class="num" id="s-sub">Rp0</span></div>
        <div class="row"><span>Biaya layanan</span><span class="num" id="s-fee">Rp0</span></div>
        <div class="row total"><span>Total</span><span class="num" id="s-total">Rp0</span></div>
      </div>
      <button class="btn primary" type="submit" style="width:100%; margin-top:16px; height:40px" id="go">Pesan dan tahan tiket</button>
    </aside>
  </div>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(() => {
  const fee = <?= json_encode($fee) ?>, old = <?= json_encode(old('attendees') ?? []) ?>;
  const esc = (v) => String(v).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  const rp = (n) => 'Rp' + new Intl.NumberFormat('id-ID').format(n);
  const box = document.getElementById('attendees');
  const render = () => {
    const keep = {};
    box.querySelectorAll('input').forEach((i) => { keep[i.name] = i.value; });
    let sub = 0, n = 0, html = '';
    document.querySelectorAll('select[data-tc]').forEach((s) => {
      const q = Number(s.value); sub += q * Number(s.dataset.price); n += q;
      for (let i = 0; i < q; i++) {
        const name = `attendees[${s.dataset.tc}][${i}]`, id = `a${s.dataset.tc}_${i}`;
        const val = keep[name] ?? (old[s.dataset.tc] || [])[i] ?? '';
        html += `<div class="field"><label for="${id}">${esc(s.dataset.name)} #${i + 1}</label><input class="input" id="${id}" name="${name}" maxlength="120"></div>`;
        setTimeout(() => { document.getElementById(id).value = val; });
      }
    });
    box.innerHTML = html || '<p class="empty full">Pilih jumlah tiket dulu.</p>';
    document.getElementById('s-count').textContent = `${n} tiket`;
    document.getElementById('s-sub').textContent = rp(sub);
    document.getElementById('s-fee').textContent = rp(n ? fee : 0);
    document.getElementById('s-total').textContent = rp(n ? sub + fee : 0);
    document.getElementById('go').disabled = !n;
  };
  document.querySelectorAll('select[data-tc]').forEach((s) => s.addEventListener('change', render));
  render();
})();
</script>
<?= $this->endSection() ?>
