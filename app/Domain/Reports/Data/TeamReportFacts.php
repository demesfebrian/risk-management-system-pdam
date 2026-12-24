<?php

declare(strict_types=1);

namespace App\Domain\Reports\Data;

use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Kri\Enums\KriStatus;
use App\Domain\Kri\Models\KriValue;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Enums\TreatmentProgressStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use Illuminate\Support\Collection;

final readonly class TeamReportFacts
{
    /**
     * @param  Collection<int, RiskAssessment>  $current  penilaian terakhir yang disetujui, per id risiko
     * @param  Collection<int, RiskAssessment>  $comparable  bagian dari $current yang memakai $matrix
     * @param  array<int, ?RiskAssessment>  $previous  pembanding per id risiko
     * @param  list<int>  $assessedNow  id risiko yang dinilai pada periode laporan
     * @param  Collection<int, RiskAssessment>  $aboveAppetite
     * @param  Collection<int, array{treatment: RiskTreatment, status: TreatmentProgressStatus}>  $mitigations  belum selesai pada tanggal laporan
     * @param  Collection<int, KriValue>  $breaches  nilai KRI terakhir yang kuning atau merah
     * @param  Collection<int, Incident>  $incidents
     * @param  Collection<int, Risk>  $newRisks
     * @param  Collection<int, RiskTreatment>  $acceptances
     * @param  Collection<int, Risk>  $closedRisks
     * @param  list<string>  $lateUnits
     * @param  array<string, int>  $unapproved  jumlah per jenis data
     */
    public function __construct(
        public int $activeRisks,
        public ?RiskMatrix $matrix,
        public Collection $current,
        public Collection $comparable,
        public array $previous,
        public array $assessedNow,
        public Collection $aboveAppetite,
        public Collection $mitigations,
        public int $completedMitigations,
        public Collection $breaches,
        public Collection $incidents,
        public string $netLoss,
        public Collection $newRisks,
        public Collection $acceptances,
        public Collection $closedRisks,
        public array $lateUnits,
        public array $unapproved,
    ) {
    }

    public function mitigationCount(TreatmentProgressStatus $status): int
    {
        return $this->mitigations->filter(fn (array $row): bool => $row['status'] === $status)->count();
    }

    public function breachCount(KriStatus $status): int
    {
        return $this->breaches->filter(fn (KriValue $value): bool => $value->status === $status)->count();
    }
}
