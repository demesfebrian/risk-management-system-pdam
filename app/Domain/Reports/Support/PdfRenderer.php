<?php

declare(strict_types=1);

namespace App\Domain\Reports\Support;

use App\Domain\MasterData\Support\Branding;
use Barryvdh\DomPDF\Facade\Pdf;

// Dipakai semua cetakan agar ukuran kertas dan nomor halamannya seragam.
final class PdfRenderer
{
    /**
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     */
    public static function render(string $view, array $data): string
    {
        $pdf = Pdf::loadView($view, [...$data, 'organization' => Branding::current()->name])
            ->setPaper('a4', 'landscape')
            ->setOption('isFontSubsettingEnabled', true);

        // Nomor halaman ditulis lewat canvas setelah render karena eksekusi PHP di template DomPDF dimatikan.
        $dompdf = $pdf->getDomPDF();
        $dompdf->render();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $canvas->page_text($canvas->get_width() - 110, $canvas->get_height() - 24, __('reports.pdf.page'), $font, 7, [0.45, 0.45, 0.45]);

        // Berada di setiap halaman agar lembar yang terpisah tetap dapat ditelusuri.
        $canvas->page_text(34, $canvas->get_height() - 24, __('reports.pdf.printed_at', ['time' => now()->timezone((string) config('app.display_timezone'))->format('d/m/Y H:i')]), $font, 7, [0.45, 0.45, 0.45]);

        return (string) $dompdf->output();
    }
}
