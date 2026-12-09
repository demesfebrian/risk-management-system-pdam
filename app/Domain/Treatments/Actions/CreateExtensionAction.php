<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Actions;

use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Treatments\Models\TreatmentExtension;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

class CreateExtensionAction
{
    public function execute(RiskTreatment $treatment, CarbonImmutable $requestedDueDate, string $reason, User $creator): TreatmentExtension
    {
        return DB::transaction(function () use ($treatment, $requestedDueDate, $reason, $creator): TreatmentExtension {
            $locked = RiskTreatment::query()->whereKey($treatment->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isActive() || $locked->due_date === null) {
                throw new LogicException('Perpanjangan hanya untuk rencana aksi yang disetujui dan belum selesai.');
            }

            if (! $requestedDueDate->greaterThan($locked->due_date)) {
                throw new InvalidArgumentException('Tenggat baru harus lebih lambat dari tenggat saat ini.');
            }

            $pending = $locked->extensions()
                ->whereIn('status', [TreatmentStatus::Draft, TreatmentStatus::Submitted, TreatmentStatus::Returned])
                ->exists();

            if ($pending) {
                throw new LogicException('Masih ada permintaan perpanjangan yang belum selesai diproses.');
            }

            $extension = new TreatmentExtension(['requested_due_date' => $requestedDueDate->toDateString(), 'reason' => $reason]);
            $extension->treatment()->associate($locked);
            $extension->previous_due_date = $locked->due_date;
            $extension->created_by = $creator->id;
            $extension->save();

            return $extension;
        });
    }
}
