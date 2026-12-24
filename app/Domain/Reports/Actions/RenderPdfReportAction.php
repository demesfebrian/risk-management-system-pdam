<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Reports\Data\ReportDocument;
use App\Domain\Reports\Support\PdfRenderer;

class RenderPdfReportAction
{
    public function execute(ReportDocument $document): string
    {
        return PdfRenderer::render('reports.pdf', ['document' => $document]);
    }
}
