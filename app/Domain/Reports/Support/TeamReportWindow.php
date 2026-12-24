<?php

declare(strict_types=1);

namespace App\Domain\Reports\Support;

use App\Domain\Reports\Models\TeamReport;
use Carbon\CarbonImmutable;

// Rentang laporan: tanggal kalender untuk data bertanggal, dan waktu UTC untuk riwayat persetujuan.
final readonly class TeamReportWindow
{
    public CarbonImmutable $start;

    public CarbonImmutable $end;

    // Status mitigasi dan KRI dihitung per akhir periode, atau per hari ini bila periodenya masih berjalan.
    public CarbonImmutable $asOf;

    public CarbonImmutable $startsAt;

    public CarbonImmutable $endsBefore;

    public function __construct(TeamReport $report)
    {
        $timezone = (string) config('app.display_timezone');
        $local = fn (CarbonImmutable $date): CarbonImmutable => CarbonImmutable::parse($date->toDateString(), $timezone)->startOfDay();
        $today = CarbonImmutable::now($timezone)->startOfDay();

        $this->start = $local($report->start_date);
        $this->end = $local($report->end_date);
        $this->asOf = $today->lessThan($this->end) ? $today : $this->end;
        $this->startsAt = $this->start->utc();
        $this->endsBefore = $this->end->addDay()->utc();
    }
}
