<?php

namespace App\Controllers\Admin;

use App\Services\ReportService;
use Dompdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Reports extends AdminBase
{
    private function range(): array
    {
        $from = $this->request->getGet('from') ?: date('Y-m-01', strtotime('-1 month'));
        $to   = $this->request->getGet('to') ?: date('Y-m-d', strtotime('+3 months'));
        $ok   = static fn ($d) => (bool) \DateTime::createFromFormat('Y-m-d', $d);

        return [$ok($from) ? $from : date('Y-m-01'), $ok($to) ? $to : date('Y-m-d')];
    }

    public function index()
    {
        [$from, $to] = $this->range();
        $type        = $this->request->getGet('type') ?: 'penjualan';
        $type        = isset(ReportService::TYPES[$type]) ? $type : 'penjualan';

        return view('admin/reports', [
            'type' => $type, 'from' => $from, 'to' => $to,
            'report' => (new ReportService(me(), $from, $to))->build($type),
        ]);
    }

    public function export(string $type, string $format)
    {
        [$from, $to] = $this->range();
        if (! isset(ReportService::TYPES[$type])) {
            $this->notFound();
        }
        $r    = (new ReportService(me(), $from, $to))->build($type);
        $name = "tiketin-{$type}-{$from}-{$to}";
        log_activity('report.export', "{$r['title']} ({$format})");

        if ($format === 'pdf') {
            $pdf = new Dompdf();
            $pdf->loadHtml(view('pdf/report', ['r' => $r, 'from' => $from, 'to' => $to]));
            $pdf->setPaper('A4', count($r['columns']) > 5 ? 'landscape' : 'portrait');
            $pdf->render();

            return $this->response->setContentType('application/pdf')
                ->setHeader('Content-Disposition', "attachment; filename=\"{$name}.pdf\"")->setBody($pdf->output());
        }

        if ($format === 'xlsx') {
            $ss    = new Spreadsheet();
            $sheet = $ss->getActiveSheet();
            $sheet->setTitle(substr($r['title'], 0, 31));
            $sheet->fromArray([["{$r['title']} — " . tgl($from) . ' s.d. ' . tgl($to)]], null, 'A1');
            $sheet->fromArray([array_values($r['columns'])], null, 'A3');
            $sheet->getStyle('A3:' . chr(64 + count($r['columns'])) . '3')->getFont()->setBold(true);
            $rows = array_map(static fn ($row) => array_map(static fn ($c) => $row[$c], array_keys($r['columns'])), $r['rows']);
            $sheet->fromArray($rows, null, 'A4');
            if ($r['totals']) {
                $sheet->fromArray([array_map(static fn ($c) => $r['totals'][$c] ?? ($c === array_key_first($r['columns']) ? 'Total' : ''), array_keys($r['columns']))], null, 'A' . (4 + count($rows)));
            }
            foreach (range('A', chr(64 + count($r['columns']))) as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            ob_start();
            (new Xlsx($ss))->save('php://output');

            return $this->response->setContentType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->setHeader('Content-Disposition', "attachment; filename=\"{$name}.xlsx\"")->setBody(ob_get_clean());
        }

        return $this->notFound();
    }
}
