<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Reports\Data\ReportDocument;
use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Users\Models\User;

class BuildReportDocumentAction
{
    public function execute(ReportType $type, User $user, ReportFilters $filters): ReportDocument
    {
        return match ($type) {
            ReportType::RiskRegister => app(BuildRiskRegisterReportAction::class)->execute($user, $filters),
            ReportType::RiskProfile => app(BuildRiskProfileReportAction::class)->execute($user, $filters),
            ReportType::RiskMap => app(BuildRiskMapReportAction::class)->execute($user, $filters),
            ReportType::RiskMonitoring => app(BuildRiskMonitoringReportAction::class)->execute($user, $filters),
            ReportType::TreatmentStatus => app(BuildTreatmentStatusReportAction::class)->execute($user, $filters),
            ReportType::Kri => app(BuildKriReportAction::class)->execute($user, $filters),
            ReportType::LossEvents => app(BuildLossEventReportAction::class)->execute($user, $filters),
        };
    }
}
