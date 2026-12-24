<?php

declare(strict_types=1);

namespace App\Domain\Reports\Support;

use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Users\Models\User;

// Kop laporan: filter yang dipakai, pembuat, dan waktu pembuatan, agar laporan cetak dapat ditelusuri.
final class ReportMeta
{
    /**
     * @param  list<string>  $matrices  nama matriks yang dipakai besaran di laporan ini
     * @return list<array{label: string, value: string}>
     */
    public static function for(ReportType $type, User $user, ReportFilters $filters, array $matrices = []): array
    {
        $meta = [];

        if ($type->usesPeriod()) {
            $meta[] = ['label' => __('reports.fields.period'), 'value' => RiskPeriod::find($filters->periodId)->name ?? '-'];
        }

        if ($type->usesDateRange() && $filters->from !== null && $filters->to !== null) {
            $meta[] = ['label' => __($type === ReportType::RiskMonitoring ? 'reports.fields.monitoring_range' : 'reports.fields.date_range'), 'value' => $filters->from->format('d/m/Y').' - '.$filters->to->format('d/m/Y')];
        }

        // Laporan posisi tidak terikat periode, jadi tanggal datanya yang dicantumkan.
        if ($meta === []) {
            $meta[] = ['label' => __('reports.fields.as_of'), 'value' => now()->timezone((string) config('app.display_timezone'))->format('d/m/Y')];
        }

        $meta[] = ['label' => __('reports.fields.unit'), 'value' => $filters->unitId !== null ? (OrgUnit::find($filters->unitId)->name ?? '-') : __('reports.filters.all_units')];
        $meta[] = ['label' => __('reports.fields.category'), 'value' => $filters->categoryId !== null ? (RiskCategory::find($filters->categoryId)->name ?? '-') : __('reports.filters.all_categories')];
        $meta[] = ['label' => __('reports.fields.process_area'), 'value' => $filters->processAreaId !== null ? (ProcessArea::find($filters->processAreaId)->name ?? '-') : __('reports.filters.all_process_areas')];

        $meta[] = ['label' => __('reports.fields.matrix'), 'value' => match (true) {
            ! $type->usesScores() => __('reports.no_scores'),
            $matrices === [] => '-',
            default => implode('; ', $matrices).(count($matrices) > 1 ? '. '.__('reports.mixed_matrices') : ''),
        }];

        $meta[] = ['label' => __('reports.fields.data_scope'), 'value' => __('reports.data_scope')];
        $meta[] = ['label' => __('reports.fields.generated_by'), 'value' => $user->name];
        $meta[] = ['label' => __('reports.fields.generated_at'), 'value' => now()->timezone((string) config('app.display_timezone'))->format('d/m/Y H:i')];

        return $meta;
    }
}
