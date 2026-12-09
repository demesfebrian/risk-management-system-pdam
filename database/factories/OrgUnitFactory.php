<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\MasterData\Enums\OrgUnitLevel;
use App\Domain\MasterData\Models\OrgUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrgUnit>
 */
class OrgUnitFactory extends Factory
{
    protected $model = OrgUnit::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('UNIT-###'),
            'name' => 'Bagian '.fake()->unique()->word(),
            'level' => OrgUnitLevel::Bagian,
            'is_active' => true,
        ];
    }
}
