<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Incidents\Models\IncidentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IncidentType>
 */
class IncidentTypeFactory extends Factory
{
    protected $model = IncidentType::class;

    public function definition(): array
    {
        return [
            'code' => 'JNS-'.fake()->unique()->numberBetween(100, 999),
            'name' => 'Kejadian '.fake()->unique()->words(2, true),
            'description' => null,
            'is_active' => true,
        ];
    }
}
