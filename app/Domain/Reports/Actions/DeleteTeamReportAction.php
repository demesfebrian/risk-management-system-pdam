<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Reports\Models\TeamReport;

class DeleteTeamReportAction
{
    public function execute(TeamReport $report): void
    {
        $report->delete();
    }
}
