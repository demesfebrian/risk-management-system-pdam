<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Enums\PeriodLogAction;
use App\Domain\MasterData\Enums\PeriodStatus;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\DB;

// FR-MD-07, BR-05: periode yang ditutup terkunci dari perubahan.
class CloseRiskPeriodAction
{
    public function execute(RiskPeriod $period, User $actor, ?string $note = null, ?string $ipAddress = null): RiskPeriod
    {
        $period->ensureOpen();

        return DB::transaction(function () use ($period, $actor, $note, $ipAddress): RiskPeriod {
            $period->forceFill([
                'status' => PeriodStatus::Closed,
                'closed_at' => now(),
                'closed_by' => $actor->id,
            ])->save();

            $period->logs()->create([
                'user_id' => $actor->id,
                'action' => PeriodLogAction::Closed,
                'reason' => $note,
                'ip_address' => $ipAddress,
            ]);

            return $period;
        });
    }
}
