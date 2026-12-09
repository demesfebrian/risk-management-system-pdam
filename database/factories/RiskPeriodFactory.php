<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\MasterData\Enums\PeriodStatus;
use App\Domain\MasterData\Enums\PeriodType;
use App\Domain\MasterData\Models\RiskPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RiskPeriod>
 */
class RiskPeriodFactory extends Factory
{
    protected $model = RiskPeriod::class;

    public function definition(): array
    {
        // Bulan berbeda per record agar periode bulanan buatan factory tidak saling tumpang tindih.
        $start = CarbonImmutable::create(2026, 1, 1)->addMonths(fake()->unique()->numberBetween(0, 600));

        return [
            'name' => 'Periode '.$start->format('Y-m'),
            'type' => PeriodType::Monthly,
            'start_date' => $start->toDateString(),
            'end_date' => PeriodType::Monthly->endDateFrom($start)->toDateString(),
        ];
    }

    public function closed(): static
    {
        return $this->state(['status' => PeriodStatus::Closed, 'closed_at' => now()]);
    }
}
