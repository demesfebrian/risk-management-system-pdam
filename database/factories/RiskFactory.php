<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Risk>
 */
class RiskFactory extends Factory
{
    protected $model = Risk::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('TST-2027-###'),
            'title' => 'Risiko '.fake()->unique()->words(3, true),
            'org_unit_id' => OrgUnit::factory(),
            'risk_category_id' => RiskCategory::factory(),
            'owner_id' => User::factory(),
            'created_by' => User::factory(),
            'identified_at' => '2027-01-15',
            'status' => RiskStatus::Draft,
        ];
    }

    public function status(RiskStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
