<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Enums\TreatmentResponse;
use App\Domain\Treatments\Enums\TreatmentStatus;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RiskTreatment>
 */
class RiskTreatmentFactory extends Factory
{
    protected $model = RiskTreatment::class;

    public function definition(): array
    {
        return [
            'risk_id' => Risk::factory(),
            'response' => TreatmentResponse::Reduce,
            'action_plan' => 'Penggantian pipa '.fake()->unique()->words(2, true),
            'pic_id' => User::factory(),
            'start_date' => '2027-03-01',
            'due_date' => '2027-06-30',
            'budget' => '150000000.00',
            'expected_output' => 'Pipa distribusi zona terganti',
            'status' => TreatmentStatus::Draft,
            'created_by' => User::factory(),
        ];
    }

    public function status(TreatmentStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
