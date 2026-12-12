<html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;color:#2a1d17;font-size:11px}
h1{font-size:22px;margin:0}p{margin:2px 0 14px;color:#6b5b51}
table{width:100%;border-collapse:collapse}th{text-align:left;color:#6b5b51;font-weight:normal;border-bottom:1px solid #d3ccc1;padding:6px 4px}
td{padding:6px 4px;border-bottom:1px solid #ebe7e0}.n{text-align:right}tr.t td{font-weight:bold;border-bottom:0}
</style></head><body>
<h1>TIKETIN · <?= esc($r['title']) ?></h1>
<p><?= esc(tgl($from)) ?> s.d. <?= esc(tgl($to)) ?> · dicetak <?= esc(tgl(date('Y-m-d H:i:s'), true)) ?> oleh <?= esc(me('name')) ?></p>
<?php $num = ['pesanan', 'tiket', 'pendapatan', 'kuota', 'terjual', 'hadir', 'persen', 'nominal']; ?>
<table><thead><tr><?php foreach ($r['columns'] as $k => $c): ?><th class="<?= in_array($k, $num, true) ? 'n' : '' ?>"><?= esc($c) ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach ($r['rows'] as $row): ?><tr><?php foreach ($r['columns'] as $k => $c): ?><td class="<?= in_array($k, $num, true) ? 'n' : '' ?>"><?= esc(\App\Services\ReportService::cell($k, $row[$k])) ?></td><?php endforeach ?></tr><?php endforeach ?>
<?php if (! $r['rows']): ?><tr><td colspan="<?= count($r['columns']) ?>">Tidak ada data.</td></tr><?php endif ?>
<?php if ($r['totals']): ?><tr class="t"><?php $i = 0; foreach ($r['columns'] as $k => $c): ?><td class="<?= isset($r['totals'][$k]) ? 'n' : '' ?>"><?= isset($r['totals'][$k]) ? esc(\App\Services\ReportService::cell($k, $r['totals'][$k])) : ($i === 0 ? 'Total' : '') ?></td><?php $i++; endforeach ?></tr><?php endif ?>
</tbody></table></body></html>
