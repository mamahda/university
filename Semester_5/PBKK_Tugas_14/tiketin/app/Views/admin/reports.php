<?= $this->extend('layouts/app') ?>
<?= $this->section('title') ?>Laporan<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $qs = '?' . http_build_query(['from' => $from, 'to' => $to]); ?>
<div class="title-row">
  <div><h1><?= esc($report['title']) ?></h1><p class="sub"><?= esc(tgl($from)) ?> s.d. <?= esc(tgl($to)) ?><?= me('role') === 'organizer' ? ' · acara Anda saja' : '' ?></p></div>
  <div class="actions"><a class="btn" href="<?= site_url("admin/reports/{$type}/xlsx") . $qs ?>">Unduh Excel</a><a class="btn primary" href="<?= site_url("admin/reports/{$type}/pdf") . $qs ?>">Unduh PDF</a></div>
</div>
<nav class="tabs" aria-label="Jenis laporan">
  <?php foreach (\App\Services\ReportService::TYPES as $k => $v): ?><a href="<?= site_url('admin/reports') . '?' . http_build_query(['type' => $k, 'from' => $from, 'to' => $to]) ?>" aria-selected="<?= $type === $k ? 'true' : 'false' ?>"><?= $v ?></a><?php endforeach ?>
</nav>
<form class="toolbar" method="get"><input type="hidden" name="type" value="<?= esc($type) ?>">
  <label for="rf">Dari</label><input class="input" id="rf" type="date" name="from" value="<?= esc($from) ?>">
  <label for="rt">sampai</label><input class="input" id="rt" type="date" name="to" value="<?= esc($to) ?>">
  <button class="btn">Terapkan</button><span class="spacer"></span><span class="count num"><?= count($report['rows']) ?> baris</span></form>
<?php if (! $report['rows']): ?><div class="empty">Tidak ada data pada rentang tanggal ini.</div><?php else: ?>
<div class="table-wrap"><table>
  <thead><tr><?php foreach ($report['columns'] as $k => $c): ?><th class="<?= in_array($k, ['pesanan', 'tiket', 'pendapatan', 'kuota', 'terjual', 'hadir', 'persen', 'nominal'], true) ? 'n' : '' ?>"><?= esc($c) ?></th><?php endforeach ?></tr></thead>
  <tbody>
    <?php foreach ($report['rows'] as $r): ?><tr><?php foreach ($report['columns'] as $k => $c): ?>
      <td class="<?= in_array($k, ['pesanan', 'tiket', 'pendapatan', 'kuota', 'terjual', 'hadir', 'persen', 'nominal'], true) ? 'n num' : '' ?>"><?= $k === 'status' ? status_pill($r[$k]) : esc(\App\Services\ReportService::cell($k, $r[$k])) ?></td>
    <?php endforeach ?></tr><?php endforeach ?>
    <?php if ($report['totals']): ?><tr style="font-weight:700"><?php $i = 0; foreach ($report['columns'] as $k => $c): ?><td class="<?= isset($report['totals'][$k]) ? 'n num' : '' ?>"><?= isset($report['totals'][$k]) ? esc(\App\Services\ReportService::cell($k, $report['totals'][$k])) : ($i === 0 ? 'Total' : '') ?></td><?php $i++; endforeach ?></tr><?php endif ?>
  </tbody>
</table></div><?php endif ?>
<?= $this->endSection() ?>
