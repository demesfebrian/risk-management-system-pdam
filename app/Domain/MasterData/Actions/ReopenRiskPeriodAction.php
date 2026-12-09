<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Enums\PeriodLogAction;
use App\Domain\MasterData\Enums\PeriodStatus;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

// BR-05: hanya Risk Admin (lewat policy) yang dapat membuka kembali, dan alasannya wajib tercatat.
class ReopenRiskPeriodAction
{
    public function execute(RiskPeriod $period, User $actor, string $reason, ?string $ipAddress = null): RiskPeriod
    {
        if (! $period->isClosed()) {
            throw new LogicException("Periode {$period->name} tidak dalam status ditutup.");
        }

        if (trim($reason) === '') {
            throw new InvalidArgumentException('Alasan pembukaan periode wajib diisi.');
        }

        return DB::transaction(function () use ($period, $actor, $reason, $ipAddress): RiskPeriod {
            $period->forceFill([
                'status' => PeriodStatus::Open,
                'closed_at' => null,
                'closed_by' => null,
            ])->save();

            $period->logs()->create([
                'user_id' => $actor->id,
                'action' => PeriodLogAction::Reopened,
                'reason' => trim($reason),
                'ip_address' => $ipAddress,
            ]);

            return $period;
        });
    }
}
