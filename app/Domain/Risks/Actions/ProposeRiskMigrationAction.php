<?php

declare(strict_types=1);

namespace App\Domain\Risks\Actions;

use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\MasterData\Data\BpkpTaxonomyTemplate;
use App\Domain\MasterData\Exceptions\NoActiveRiskMatrixException;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\Risks\Data\LegacyCategoryMap;
use App\Domain\Risks\Data\RiskMigrationProposal;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Enums\TreatmentResponse;
use App\Domain\Treatments\Models\RiskTreatment;

// Hanya membaca. Risiko yang ditutup atau ditolak adalah riwayat, jadi tidak ikut dipindahkan.
class ProposeRiskMigrationAction
{
    /**
     * @return list<RiskMigrationProposal>
     */
    public function execute(): array
    {
        $matrix = RiskMatrix::active() ?? throw new NoActiveRiskMatrixException();
        $categories = RiskCategory::query()->where('is_active', true)->get()->keyBy('code');
        $areas = ProcessArea::query()->where('is_active', true)->get()->keyBy(fn (ProcessArea $area): string => mb_strtolower($area->name));
        $newCodes = array_column(BpkpTaxonomyTemplate::CATEGORIES, 'code');

        $proposals = [];
        $risks = Risk::query()
            ->whereNotIn('status', [RiskStatus::Closed, RiskStatus::Rejected])
            ->with(['orgUnit', 'owner', 'category.parent', 'processArea', 'causes', 'assessments', 'treatments'])
            ->orderBy('code')
            ->lazy(200);

        foreach ($risks as $risk) {
            $root = $risk->category->parent ?? $risk->category;
            $legacy = ! in_array($root->code, $newCodes, true);
            $map = $legacy ? LegacyCategoryMap::for($root->name) : ['categories' => [], 'area' => null];
            $suggested = array_values(array_filter(array_map(fn (string $code): ?RiskCategory => $categories->get($code), $map['categories'])));

            $assessed = $risk->assessments->isNotEmpty();
            $current = $risk->assessments->contains(fn (RiskAssessment $assessment): bool => $assessment->risk_matrix_id === $matrix->id && $assessment->status === AssessmentStatus::Approved);
            $needsReassessment = $assessed && ! $current;

            if (! $legacy && (! $needsReassessment || $risk->needs_reassessment)) {
                continue;
            }

            $proposals[] = new RiskMigrationProposal(
                risk: $risk,
                legacyCategory: $legacy,
                categories: $suggested,
                area: $risk->processArea ?? ($map['area'] !== null ? $areas->get(mb_strtolower($map['area'])) : null),
                needsReassessment: $needsReassessment,
                hasAcceptance: $risk->treatments->contains(fn (RiskTreatment $treatment): bool => $treatment->response === TreatmentResponse::Accept),
            );
        }

        return $proposals;
    }
}
