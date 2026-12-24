<?php

declare(strict_types=1);

namespace App\Domain\Treatments\Actions;

use App\Domain\Notifications\Notifications\WorkflowNotification;
use App\Domain\Treatments\Models\RiskAcceptanceOpinion;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Treatments\Support\OpinionGivers;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Exceptions\NotApproverException;
use App\Domain\Workflow\Exceptions\WorkflowBlockedException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;

// FR-RT-08: pendapat bukan persetujuan; status dokumen tidak berubah, hanya membuka giliran Direksi.
class GiveAcceptanceOpinionAction
{
    public function execute(RiskTreatment $treatment, User $actor, string $text): RiskAcceptanceOpinion
    {
        $text = trim($text);

        if ($text === '') {
            throw new InvalidArgumentException('Pendapat wajib diisi.');
        }

        $opinion = DB::transaction(function () use ($treatment, $actor, $text): RiskAcceptanceOpinion {
            // Dikunci agar dua kiriman bersamaan tidak menghasilkan dua pendapat untuk pengajuan yang sama.
            $locked = RiskTreatment::query()->whereKey($treatment->id)->lockForUpdate()->firstOrFail();
            $treatment->setRawAttributes($locked->getAttributes(), true);

            if (! $treatment->awaitsOpinion()) {
                throw new WorkflowBlockedException('treatments.errors.opinion_not_awaited');
            }

            if (! OpinionGivers::allows($actor, $treatment)) {
                throw new NotApproverException();
            }

            $opinion = new RiskAcceptanceOpinion(['opinion' => $text, 'capacity' => OpinionGivers::capacityOf($actor), 'user_id' => $actor->id]);
            $opinion->treatment()->associate($treatment);
            $opinion->save();

            $treatment->opinion()->associate($opinion);
            $treatment->save();

            return $opinion;
        });

        Notification::send($treatment->approversForCurrentStep(), new WorkflowNotification($treatment, WorkflowNotification::AWAITING, $treatment->creator->name, null));

        return $opinion;
    }
}
