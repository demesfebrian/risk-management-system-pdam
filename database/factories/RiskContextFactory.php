<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Contexts\Enums\RiskContextStatus;
use App\Domain\Contexts\Models\RiskContext;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Hanya kepala konteks; baris sasaran dan lainnya dibuat lewat CreateRiskContextAction.
 *
 * @extends Factory<RiskContext>
 */
class RiskContextFactory extends Factory
{
    protected $model = RiskContext::class;

    public function definition(): array
    {
        return [
            'org_unit_id' => OrgUnit::factory(),
            'risk_period_id' => RiskPeriod::factory(),
            'owner_id' => User::factory(),
            'created_by' => User::factory(),
        ];
    }

    public function status(RiskContextStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
