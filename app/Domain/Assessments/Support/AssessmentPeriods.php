<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Support;

use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Models\Risk;
use Illuminate\Database\Eloquent\Collection;

final class AssessmentPeriods
{
    /**
     * Satu penilaian per risiko per periode (FR-RA-01): periode terbuka yang belum dinilai untuk risiko ini.
     *
     * @return Collection<int, RiskPeriod>
     */
    public static function available(Risk $risk): Collection
    {
        return RiskPeriod::query()
            ->open()
            ->whereNotIn('id', RiskAssessment::query()->where('risk_id', $risk->id)->select('risk_period_id'))
            ->orderByDesc('start_date')
            ->get();
    }
}
