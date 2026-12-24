<?php

declare(strict_types=1);

namespace App\Domain\Reports\Support;

use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Builder;

// Pembatasan unit kerja pembuat laporan (FR-UM-06) ditambah filter unit, kategori, dan area proses laporan.
final class ReportScope
{
    /**
     * @param  Builder<Risk>  $risk
     * @return Builder<Risk>
     */
    public static function risks(Builder $risk, User $user, ReportFilters $filters): Builder
    {
        $unitIds = $filters->unitIds();
        $categoryIds = $filters->categoryIds();

        return $risk->visibleTo($user)
            ->when($unitIds !== null, fn (Builder $query) => $query->whereIn('org_unit_id', $unitIds))
            ->when($categoryIds !== null, fn (Builder $query) => $query->whereIn('risk_category_id', $categoryIds))
            ->when($filters->processAreaId !== null, fn (Builder $query) => $query->where('process_area_id', $filters->processAreaId));
    }
}
