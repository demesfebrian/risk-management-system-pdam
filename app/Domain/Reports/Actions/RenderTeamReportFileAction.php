<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Reports\Data\ReportDocument;
use App\Domain\Reports\Enums\ReportFormat;
use App\Domain\Reports\Models\TeamReport;
use App\Domain\Reports\Support\ReportSnapshot;
use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RenderTeamReportFileAction
{
    public function __construct(
        private readonly BuildTeamReportAction $buildReport,
        private readonly RenderPdfReportAction $renderPdf,
        private readonly RenderXlsxReportAction $renderXlsx,
    ) {
    }

    // Draft selalu memakai data terkini; laporan terbit memakai file yang dibuat sekali dari isi yang dibekukan.
    public function execute(TeamReport $report, ReportFormat $format, User $actor): string
    {
        if (! $report->isPublished()) {
            return $this->render($this->buildReport->execute($report, $actor), $format);
        }

        return $this->stored($report, $format);
    }

    public function stored(TeamReport $report, ReportFormat $format): string
    {
        $column = $format === ReportFormat::Pdf ? 'pdf_path' : 'xlsx_path';
        $path = $report->getAttribute($column);
        if ($path !== null && $report->disk !== null && Storage::disk($report->disk)->exists($path)) {
            return (string) Storage::disk($report->disk)->get($path);
        }

        $contents = $this->render(ReportSnapshot::unpack((array) $report->content), $format);

        // Disk lampiran ikut di-backup, sedangkan disk laporan biasa dibersihkan berkala.
        $disk = (string) config('rms.attachments.disk');
        $path = $report->getMorphClass().'/'.$report->id.'/'.Str::uuid7()->toString().'.'.$format->value;
        Storage::disk($disk)->put($path, $contents);
        $report->forceFill(['disk' => $disk, $column => $path])->save();

        return $contents;
    }

    private function render(ReportDocument $document, ReportFormat $format): string
    {
        return match ($format) {
            ReportFormat::Pdf => $this->renderPdf->execute($document),
            ReportFormat::Xlsx => $this->renderXlsx->execute($document),
        };
    }
}
