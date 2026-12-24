<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Incidents\Data\IncidentData;
use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Reports\Data\ReportColumn;
use App\Domain\Reports\Data\ReportDocument;
use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Data\ReportSection;
use App\Domain\Reports\Enums\ColumnType;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Support\ApprovalRecords;
use App\Domain\Reports\Support\ReportMeta;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Builder;

// FR-RP-05: insiden terverifikasi (Disetujui atau Ditutup) menurut tanggal kejadian.
class BuildLossEventReportAction
{
    private const array AMOUNTS = ['potential_loss', 'actual_loss', 'recovery_amount', 'net_loss'];

    public function execute(User $user, ReportFilters $filters): ReportDocument
    {
        $unitIds = $filters->unitIds();
        $categoryIds = $filters->categoryIds();

        $incidents = Incident::query()
            ->visibleTo($user)
            ->whereIn('status', [IncidentStatus::Approved, IncidentStatus::Closed])
            ->when($filters->from !== null, fn (Builder $query) => $query->where('occurred_at', '>=', $filters->from?->toDateString()))
            ->when($filters->to !== null, fn (Builder $query) => $query->where('occurred_at', '<=', $filters->to?->toDateString()))
            ->when($unitIds !== null, fn (Builder $query) => $query->whereIn('org_unit_id', $unitIds))
            ->when($categoryIds !== null, fn (Builder $query) => $query->whereIn('risk_category_id', $categoryIds))
            ->when($filters->processAreaId !== null, fn (Builder $query) => $query->whereHas('risk', fn (Builder $risk) => $risk->where('process_area_id', $filters->processAreaId)))
            ->with(['orgUnit', 'type', 'category'])
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get();

        $rows = [];
        $totals = array_fill_keys(self::AMOUNTS, 0);
        $types = [];

        foreach ($incidents as $incident) {
            $rows[] = [
                count($rows) + 1,
                $incident->code,
                $incident->occurred_at,
                $incident->occurred_time,
                $incident->title,
                $incident->orgUnit->name,
                $incident->type->name,
                $incident->category->name,
                $incident->status->label(),
                $incident->location,
                $incident->immediate_action,
                $incident->disruption_hours,
                $incident->affected_customers,
                $incident->potential_loss,
                $incident->actual_loss,
                $incident->recovery_amount,
                $incident->net_loss,
            ];

            // Dijumlahkan dalam sen agar total rupiah tidak terkena galat pembulatan float.
            foreach (self::AMOUNTS as $amount) {
                $totals[$amount] += IncidentData::cents($incident->{$amount});
            }

            $types[$incident->type->id] ??= ['name' => $incident->type->name, 'count' => 0, 'actual' => 0, 'net' => 0];
            $types[$incident->type->id]['count']++;
            $types[$incident->type->id]['actual'] += IncidentData::cents($incident->actual_loss);
            $types[$incident->type->id]['net'] += IncidentData::cents($incident->net_loss);
        }

        uasort($types, fn (array $a, array $b): int => [$b['net'], $a['name']] <=> [$a['net'], $b['name']]);

        $sections = [
            new ReportSection(
                title: __('reports.loss.by_type'),
                columns: [
                    new ReportColumn(__('incidents.fields.type'), width: 30),
                    new ReportColumn(__('reports.columns.count'), ColumnType::Integer, 12),
                    new ReportColumn(__('incidents.fields.actual_loss'), ColumnType::Money, 20),
                    new ReportColumn(__('incidents.fields.net_loss'), ColumnType::Money, 20),
                ],
                rows: array_values(array_map(fn (array $type): array => [
                    $type['name'],
                    $type['count'],
                    IncidentData::fromCents($type['actual']),
                    IncidentData::fromCents($type['net']),
                ], $types)),
                footer: $rows !== [] ? [__('reports.columns.total'), count($rows), IncidentData::fromCents($totals['actual_loss']), IncidentData::fromCents($totals['net_loss'])] : null,
            ),
            new ReportSection(
                title: __('reports.loss.section'),
                columns: [
                    new ReportColumn(__('reports.columns.number'), ColumnType::Integer, 6),
                    new ReportColumn(__('incidents.fields.code'), width: 20),
                    new ReportColumn(__('incidents.fields.occurred_at'), ColumnType::Date, 12),
                    new ReportColumn(__('incidents.fields.occurred_time'), width: 10),
                    new ReportColumn(__('incidents.fields.title'), width: 34),
                    new ReportColumn(__('incidents.fields.unit'), width: 20),
                    new ReportColumn(__('incidents.fields.type'), width: 18),
                    new ReportColumn(__('incidents.fields.category'), width: 18),
                    new ReportColumn(__('reports.columns.status'), width: 12),
                    new ReportColumn(__('incidents.fields.location'), width: 24),
                    new ReportColumn(__('incidents.fields.immediate_action'), width: 34),
                    new ReportColumn(__('incidents.fields.disruption_hours'), ColumnType::Decimal, 14),
                    new ReportColumn(__('incidents.fields.affected_customers'), ColumnType::Integer, 14),
                    new ReportColumn(__('incidents.fields.potential_loss'), ColumnType::Money, 18),
                    new ReportColumn(__('incidents.fields.actual_loss'), ColumnType::Money, 18),
                    new ReportColumn(__('incidents.fields.recovery_amount'), ColumnType::Money, 18),
                    new ReportColumn(__('incidents.fields.net_loss'), ColumnType::Money, 18),
                ],
                rows: $rows,
                footer: $rows !== [] ? [null, __('reports.columns.total'), null, null, null, null, null, null, null, null, null, null, null, ...array_map(fn (int $cents): string => IncidentData::fromCents($cents), array_values($totals))] : null,
            ),
        ];

        $sections[] = ApprovalRecords::section(['incident' => array_values($incidents->modelKeys())]);

        return new ReportDocument(ReportType::LossEvents, ReportType::LossEvents->label(), ReportMeta::for(ReportType::LossEvents, $user, $filters), $sections);
    }
}
