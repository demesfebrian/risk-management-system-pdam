<?php

declare(strict_types=1);

namespace App\Domain\Contexts\Actions;

use App\Domain\Contexts\Data\RiskContextData;
use App\Domain\Contexts\Models\RiskContext;
use App\Domain\Risks\Actions\EnsureValidRiskOwner;
use Illuminate\Support\Facades\DB;
use LogicException;

// Unit dan periode tidak dapat diganti karena keduanya menjadi identitas konteks.
class UpdateRiskContextAction
{
    public function __construct(private readonly SyncRiskContextRowsAction $syncRows)
    {
    }

    public function execute(RiskContext $context, RiskContextData $data): RiskContext
    {
        // BR-04: data yang disetujui hanya berubah lewat revisi.
        if (! $context->status->isEditable()) {
            throw new LogicException("Konteks berstatus {$context->status->value} tidak dapat diubah langsung.");
        }

        $context->period->ensureOpen();
        EnsureValidRiskOwner::check($data->ownerId, $context->orgUnit);

        return DB::transaction(function () use ($context, $data): RiskContext {
            $context->fill(['owner_id' => $data->ownerId])->save();
            $this->syncRows->execute($context, $data);

            return $context;
        });
    }
}
