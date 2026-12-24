<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Reports\Data\ReportColumn;
use App\Domain\Reports\Data\ReportDocument;
use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Data\ReportSection;
use App\Domain\Reports\Enums\ColumnType;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Support\ApprovalRecords;
use App\Domain\Reports\Support\ReportMeta;
use App\Domain\Reports\Support\ReportScope;
use App\Domain\Treatments\Enums\TreatmentProgressStatus;
use App\Domain\Treatments\Enums\TreatmentResponse;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Builder;

// FR-RP-05: rencana aksi yang disetujui (tanpa risk acceptance) beserta status pemantauannya per hari ini.
class BuildTreatmentStatusReportAction
{
    public function execute(User $user, ReportFilters $filters): ReportDocument
    {
        $today = RiskTreatment::today();
        $treatments = RiskTreatment::query()
            ->where('status', TreatmentStatus::Approved)
            ->whereIn('response', TreatmentResponse::actionPlanCases())
            ->whereHas('risk', fn (Builder $risk) => ReportScope::risks($risk, $user, $filters))
            ->with(['risk.orgUnit', 'pic'])
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        $rows = [];
        $units = [];

        foreach ($treatments as $treatment) {
            $status = $treatment->progressStatus($today);
            $unit = $treatment->risk->orgUnit;

            $rows[] = [
                count($rows) + 1,
                $treatment->risk->code,
                $treatment->risk->title,
                $unit->name,
                $treatment->response->label(),
                $treatment->action_plan,
                $treatment->pic->name ?? null,
                $treatment->start_date,
                $treatment->due_date,
                $treatment->progress,
                $treatment->completed_at,
                $status?->label(),
            ];

            $units[$unit->id] ??= ['name' => $unit->name, 'on_track' => 0, 'at_risk' => 0, 'overdue' => 0, 'completed' => 0];
            if ($status !== null) {
                $units[$unit->id][$status->value]++;
            }
        }

        uasort($units, fn (array $a, array $b): int => strcmp($a['name'], $b['name']));
        $statuses = [TreatmentProgressStatus::OnTrack, TreatmentProgressStatus::AtRisk, TreatmentProgressStatus::Overdue, TreatmentProgressStatus::Completed];

        $summaryColumns = [new ReportColumn(__('risks.fields.unit'), width: 30)];
        foreach ($statuses as $status) {
            $summaryColumns[] = new ReportColumn($status->label(), ColumnType::Integer, 12);
        }
        $summaryColumns[] = new ReportColumn(__('reports.columns.total'), ColumnType::Integer, 12);

        $summaryRows = [];
        $totals = array_fill(0, count($statuses) + 1, 0);
        foreach ($units as $unit) {
            $counts = array_map(fn (TreatmentProgressStatus $status): int => $unit[$status->value], $statuses);
            $counts[] = array_sum($counts);
            $summaryRows[] = [$unit['name'], ...$counts];
            $totals = array_map(fn (int $total, int $count): int => $total + $count, $totals, $counts);
        }

        $sections = [
            new ReportSection(
                title: __('reports.treatments.summary'),
                columns: $summaryColumns,
                rows: $summaryRows,
                footer: $summaryRows !== [] ? [__('reports.columns.total'), ...$totals] : null,
            ),
            new ReportSection(
                title: __('reports.treatments.section'),
                columns: [
                    new ReportColumn(__('reports.columns.number'), ColumnType::Integer, 6),
                    new ReportColumn(__('reports.columns.risk_code'), width: 16),
                    new ReportColumn(__('reports.columns.risk'), width: 30),
                    new ReportColumn(__('risks.fields.unit'), width: 20),
                    new ReportColumn(__('treatments.fields.response'), width: 12),
                    new ReportColumn(__('treatments.fields.action_plan'), width: 40),
                    new ReportColumn(__('treatments.fields.pic'), width: 20),
                    new ReportColumn(__('treatments.fields.start_date'), ColumnType::Date, 12),
                    new ReportColumn(__('treatments.fields.due_date'), ColumnType::Date, 12),
                    new ReportColumn(__('reports.columns.progress'), ColumnType::Integer, 10),
                    new ReportColumn(__('reports.columns.completed_at'), ColumnType::Date, 12),
                    new ReportColumn(__('reports.columns.status'), width: 14),
                ],
                rows: $rows,
                note: __('reports.treatments.note', ['date' => $today->format('d/m/Y')]),
            ),
        ];

        $sections[] = ApprovalRecords::section(['risk_treatment' => array_values($treatments->modelKeys())]);

        return new ReportDocument(ReportType::TreatmentStatus, ReportType::TreatmentStatus->label(), ReportMeta::for(ReportType::TreatmentStatus, $user, $filters), $sections);
    }
}
