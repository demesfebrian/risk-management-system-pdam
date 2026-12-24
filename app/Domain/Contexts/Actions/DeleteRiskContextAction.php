<?php

declare(strict_types=1);

namespace App\Domain\Contexts\Actions;

use App\Domain\Contexts\Models\RiskContext;
use Illuminate\Support\Facades\DB;
use LogicException;

class DeleteRiskContextAction
{
    public function execute(RiskContext $context): void
    {
        if (! $context->isDeletable()) {
            throw new LogicException('Konteks yang sudah pernah diajukan tidak dapat dihapus kecuali ditolak.');
        }

        $context->period->ensureOpen();
        SyncRiskContextRowsAction::ensureObjectivesUnused($context->objectives()->pluck('id')->all());

        // Baris dihapus lewat model agar nilai lamanya tercatat (FR-AT-01).
        DB::transaction(function () use ($context): void {
            $context->objectives()->get()->each->delete();
            $context->stakeholders()->get()->each->delete();
            $context->regulations()->get()->each->delete();
            $context->delete();
        });
    }
}
