<?php

declare(strict_types=1);

namespace App\Domain\Risks\Actions;

use App\Domain\Audit\Support\AuditContext;
use App\Domain\Risks\Data\RiskMigrationDecision;
use App\Domain\Risks\Data\RiskMigrationProposal;
use App\Domain\Risks\Models\Risk;
use App\Domain\Risks\Models\RiskMigrationBatch;
use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

// Pengecualian BR-04 yang disengaja: kategori risiko Approved ikut pindah karena taksonominya berganti, atas
// pemeriksaan Risk Owner. Status dan nilai penilaian tidak diubah; penilaian ulang tetap melalui approval.
class ApplyRiskMigrationAction
{
    /**
     * @param  list<RiskMigrationProposal>  $proposals
     * @param  list<RiskMigrationDecision>  $decisions
     */
    public function execute(array $proposals, array $decisions, User $actor): RiskMigrationBatch
    {
        $byRisk = [];
        foreach ($decisions as $decision) {
            $byRisk[$decision->riskId] = $decision;
        }

        return AuditContext::runAs($actor, null, 'rms:migrate-risk-taxonomy', fn (): RiskMigrationBatch => DB::transaction(function () use ($proposals, $byRisk, $actor): RiskMigrationBatch {
            $batch = RiskMigrationBatch::create(['applied_by' => $actor->id]);

            foreach ($proposals as $proposal) {
                $decision = $byRisk[$proposal->risk->id] ?? null;
                $risk = Risk::query()->lockForUpdate()->findOrFail($proposal->risk->id);
                if ($risk->risk_category_id !== $proposal->risk->risk_category_id) {
                    throw new LogicException("Kategori {$risk->code} berubah selama pemindahan.");
                }

                $flag = $proposal->needsReassessment && ! $risk->needs_reassessment;
                if ($decision === null && ! $flag) {
                    continue;
                }

                $batch->items()->create([
                    'risk_id' => $risk->id,
                    'old_category_id' => $risk->risk_category_id,
                    'new_category_id' => $decision !== null ? $decision->category->id : $risk->risk_category_id,
                    'old_process_area_id' => $risk->process_area_id,
                    'new_process_area_id' => $decision !== null ? $decision->area->id : $risk->process_area_id,
                    'reviewed_by' => $decision?->reviewerId,
                    'flagged' => $flag,
                ]);

                if ($decision !== null) {
                    $risk->risk_category_id = $decision->category->id;
                    $risk->process_area_id = $decision->area->id;
                }
                $risk->needs_reassessment = $risk->needs_reassessment || $flag;
                $risk->save();
            }

            return $batch;
        }));
    }
}
