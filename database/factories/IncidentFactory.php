<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Incidents\Enums\IncidentStatus;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Incidents\Models\IncidentType;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Incident>
 */
class IncidentFactory extends Factory
{
    protected $model = Incident::class;

    public function definition(): array
    {
        return [
            'code' => 'INS-'.fake()->unique()->numerify('###-####'),
            'title' => 'Pipa pecah '.fake()->unique()->words(2, true),
            'description' => 'Pipa transmisi pecah di ruas jalan utama.',
            'cause' => 'Tekanan berlebih dan pipa berumur.',
            'org_unit_id' => OrgUnit::factory(),
            'incident_type_id' => IncidentType::factory(),
            'risk_category_id' => RiskCategory::factory(),
            'risk_id' => null,
            'occurred_at' => '2027-03-10',
            'discovered_at' => '2027-03-10',
            'potential_loss' => '50000000.00',
            'actual_loss' => '20000000.00',
            'recovery_amount' => '5000000.00',
            'net_loss' => '15000000.00',
            'verifier_id' => User::factory(),
            'status' => IncidentStatus::Draft,
            'created_by' => User::factory(),
        ];
    }

    public function status(IncidentStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
