<?php

declare(strict_types=1);

namespace App\Domain\Reports\Data;

use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Incidents\Data\IncidentData;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\MasterData\Models\RiskPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final readonly class DashboardData
{
    /**
     * @param  array<string, int>  $inherentCells  jumlah risiko per sel "kemungkinan:dampak" pada $matrix
     * @param  array<string, int>  $residualCells
     * @param  array<string, int>  $targetCells
     * @param  list<array{name: string, color: string, count: int}>  $levels
     * @param  list<array{category: RiskCategory, count: int, above: int}>  $categories
     * @param  list<array{area: ?ProcessArea, count: int, above: int}>  $processAreas
     * @param  Collection<int, RiskAssessment>  $topRisks
     * @param  list<array{unit: OrgUnit, on_track: int, at_risk: int, overdue: int}>  $mitigationByUnit
     * @param  array{green: int, yellow: int, red: int, no_threshold: int, no_value: int}  $kriCounts
     * @param  Collection<int, RiskKri>  $redKris
     * @param  list<array{month: CarbonImmutable, green: int, yellow: int, red: int, no_threshold: int}>  $kriTrend
     * @param  list<array{month: CarbonImmutable, count: int, net_loss: string}>  $lossTrend
     */
    public function __construct(
        public ?RiskPeriod $period,
        public ?RiskMatrix $matrix,
        public int $assessedCount,
        public int $aboveAppetiteCount,
        public int $otherMatrixCount,
        public array $inherentCells,
        public array $residualCells,
        public array $targetCells,
        public array $levels,
        public array $categories,
        public array $processAreas,
        public Collection $topRisks,
        public array $mitigationByUnit,
        public array $kriCounts,
        public Collection $redKris,
        public array $kriTrend,
        public array $lossTrend,
    ) {
    }

    public function overdueCount(): int
    {
        return array_sum(array_column($this->mitigationByUnit, 'overdue'));
    }

    public function trendNetLoss(): string
    {
        return IncidentData::fromCents(
            array_sum(array_map(fn (array $row): int => IncidentData::cents($row['net_loss']), $this->lossTrend)),
        );
    }
}
