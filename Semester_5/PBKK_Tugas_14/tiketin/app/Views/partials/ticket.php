<article class="ticket<?= $t['status'] !== 'Valid' ? ' used' : '' ?>" id="<?= esc($t['ticket_code']) ?>">
  <div class="body">
    <span class="meta"><?= esc($t['ticket_name']) ?> · <?= status_pill($t['status']) ?></span>
    <h3><?= esc($t['event_name']) ?></h3>
    <span><?= esc(tgl($t['event_date'])) ?>, <?= jam($t['start_time']) ?> WIB</span>
    <span><?= esc($t['venue']) ?></span>
    <span>Atas nama <b><?= esc($t['attendee_name']) ?></b></span>
    <span class="code"><?= esc($t['ticket_code']) ?></span>
    <a class="card-link" href="<?= site_url('my/tickets/' . $t['ticket_code'] . '/pdf') ?>" style="margin-top:8px">Unduh PDF</a>
  </div>
  <div class="qr"><img src="<?= qr_svg($t['qr_token']) ?>" alt="QR tiket <?= esc($t['ticket_code']) ?>" width="168" height="168"></div>
</article>
