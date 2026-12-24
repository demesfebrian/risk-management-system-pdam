<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Actions;

use App\Domain\Treatments\Data\ProgressDetails;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Treatments\Models\TreatmentProgressUpdate;
use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

// FR-RT-03: update dimulai sebagai Draft agar bukti dapat dilampirkan sebelum diajukan.
class CreateProgressUpdateAction
{
    public function execute(RiskTreatment $treatment, int $progress, string $note, User $creator, ProgressDetails $details = new ProgressDetails()): TreatmentProgressUpdate
    {
        if ($progress < 0 || $progress > 100) {
            throw new InvalidArgumentException('Progres harus 0 sampai 100.');
        }

        return DB::transaction(function () use ($treatment, $progress, $note, $creator, $details): TreatmentProgressUpdate {
            // Dikunci agar dua pengguna tidak membuat dua update berjalan sekaligus.
            $locked = RiskTreatment::query()->whereKey($treatment->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isActive()) {
                throw new LogicException('Progres hanya dapat diperbarui pada rencana aksi yang disetujui dan belum selesai.');
            }

            $pending = $locked->progressUpdates()
                ->whereIn('status', [TreatmentStatus::Draft, TreatmentStatus::Submitted, TreatmentStatus::Returned])
                ->exists();

            if ($pending) {
                throw new LogicException('Masih ada update progres yang belum selesai diproses.');
            }

            $update = new TreatmentProgressUpdate(['progress' => $progress, 'note' => $note, ...$details->toArray()]);
            $update->treatment()->associate($locked);
            $update->created_by = $creator->id;
            $update->save();

            return $update;
        });
    }
}
