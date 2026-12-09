<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Actions;

use App\Domain\Incidents\Data\IncidentData;
use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Incidents\Support\EscalationThreshold;
use App\Domain\Notifications\Notifications\IncidentEscalationNotification;
use App\Domain\Notifications\Support\Recipients;
use App\Domain\Users\Enums\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

// FR-LE-06: insiden yang kerugian aktualnya mencapai ambang dieskalasi ke Direksi dan Risk Admin sekali saja,
// sejak diajukan dan tanpa menunggu verifikasi agar pimpinan cepat tahu.
class EscalateIncidentAction
{
    public function execute(Incident $incident): bool
    {
        $threshold = EscalationThreshold::current();
        if ($threshold === null) {
            return false;
        }

        $escalated = DB::transaction(function () use ($incident, $threshold): bool {
            $locked = Incident::query()->whereKey($incident->id)->lockForUpdate()->first();

            if ($locked === null
                || $locked->escalated_at !== null
                || in_array($locked->status, [IncidentStatus::Draft, IncidentStatus::Rejected], true)
                || IncidentData::cents($locked->actual_loss) < IncidentData::cents($threshold)) {
                return false;
            }

            $locked->escalated_at = now();
            $locked->save();
            $incident->setRawAttributes($locked->getAttributes(), true);

            return true;
        });

        if (! $escalated) {
            return false;
        }

        $recipients = Recipients::withRole(Role::Direksi)
            ->merge(Recipients::riskAdmins())
            ->unique('id');

        Notification::send($recipients, new IncidentEscalationNotification($incident, $threshold));

        return true;
    }
}
