<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Reports\Models\TeamReport;

class UpdateTeamReportAction
{
    /**
     * @param  array<string, mixed>  $narrative
     */
    public function execute(TeamReport $report, array $narrative): TeamReport
    {
        $report->fill($narrative)->save();

        return $report;
    }
}
