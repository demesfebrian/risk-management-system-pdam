<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\MasterData\Support\Branding;
use App\Domain\Reports\Data\ReportDocument;
use Barryvdh\DomPDF\Facade\Pdf;

class RenderPdfReportAction
{
    public function execute(ReportDocument $document): string
    {
        $pdf = Pdf::loadView('reports.pdf', [
            'document' => $document,
            'organization' => Branding::current()->name,
        ])->setPaper('a4', 'landscape')->setOption('isFontSubsettingEnabled', true);

        // Nomor halaman ditulis lewat canvas setelah render karena eksekusi PHP di template DomPDF dimatikan.
        $dompdf = $pdf->getDomPDF();
        $dompdf->render();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $canvas->page_text($canvas->get_width() - 110, $canvas->get_height() - 24, __('reports.pdf.page'), $font, 7, [0.45, 0.45, 0.45]);

        return (string) $dompdf->output();
    }
}
