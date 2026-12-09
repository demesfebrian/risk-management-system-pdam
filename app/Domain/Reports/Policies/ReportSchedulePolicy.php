<?php

declare(strict_types=1);

namespace App\Domain\Reports\Policies;

use App\Domain\Reports\Models\ReportSchedule;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;

// FR-RP-07: jadwal hanya milik pembuatnya dan terkirim ke email akunnya sendiri.
class ReportSchedulePolicy
{
    public function create(User $actor): bool
    {
        return $actor->can(Permission::RisksView->value);
    }

    public function update(User $actor, ReportSchedule $schedule): bool
    {
        return $schedule->user_id === $actor->id && $actor->can(Permission::RisksView->value);
    }

    public function delete(User $actor, ReportSchedule $schedule): bool
    {
        return $this->update($actor, $schedule);
    }
}
