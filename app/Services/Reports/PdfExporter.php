<?php

namespace App\Services\Reports;

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Merender ReportData ke PDF dari view Blade "reports.pdf" menggunakan Dompdf.
 */
class PdfExporter
{
    public function export(ReportData $report): string
    {
        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('reports.pdf', ['report' => $report])->render());
        $dompdf->setPaper('A4', count($report->columns) > 7 ? 'landscape' : 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
