<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\MasterData\Enums\PeriodType;
use App\Domain\Reports\Models\TeamReport;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;

// FR-RP-08: satu laporan untuk setiap jenis dan periode; indeks unik di database menahan pembuatan ganda.
class CreateTeamReportAction
{
    public function execute(PeriodType $type, CarbonImmutable $start, User $creator): TeamReport
    {
        $report = new TeamReport();
        $report->forceFill([
            'type' => $type,
            'start_date' => $start->toDateString(),
            'end_date' => $type->endDateFrom($start)->toDateString(),
            'created_by' => $creator->id,
        ])->save();

        return $report;
    }
}
