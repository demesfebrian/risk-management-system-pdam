<?php

declare(strict_types=1);

namespace App\Domain\Risks\Actions;

use App\Domain\Audit\Support\AuditContext;
use App\Domain\Risks\Models\Risk;
use App\Domain\Risks\Models\RiskMigrationBatch;
use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

// Risiko yang kategorinya sudah diubah orang sesudah pemindahan tidak ditimpa, hanya dilaporkan.
class UndoRiskMigrationAction
{
    /**
     * @return array{restored: int, skipped: list<string>}
     */
    public function execute(RiskMigrationBatch $batch, User $actor, bool $dryRun = false): array
    {
        return AuditContext::runAs($actor, null, 'rms:migrate-risk-taxonomy', fn (): array => DB::transaction(function () use ($batch, $actor, $dryRun): array {
            $batch = RiskMigrationBatch::query()->lockForUpdate()->findOrFail($batch->id);
            if ($batch->undone_at !== null) {
                throw new LogicException(__('risks.migration.errors.already_undone', ['id' => $batch->id]));
            }

            $restored = 0;
            $skipped = [];
            foreach ($batch->items as $item) {
                $risk = Risk::query()->lockForUpdate()->findOrFail($item->risk_id);
                if ($risk->risk_category_id !== $item->new_category_id || $risk->process_area_id !== $item->new_process_area_id) {
                    $skipped[] = $risk->code;

                    continue;
                }

                $restored++;
                if ($dryRun) {
                    continue;
                }
                $risk->risk_category_id = $item->old_category_id;
                $risk->process_area_id = $item->old_process_area_id;
                if ($item->flagged) {
                    $risk->needs_reassessment = false;
                }
                $risk->save();
            }

            if (! $dryRun) {
                $batch->update(['undone_by' => $actor->id, 'undone_at' => now()]);
            }

            return ['restored' => $restored, 'skipped' => $skipped];
        }));
    }
}
