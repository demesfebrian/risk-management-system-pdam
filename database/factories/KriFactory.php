<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Kri\Enums\KriDirection;
use App\Domain\Kri\Enums\KriFrequency;
use App\Domain\Kri\Models\Kri;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kri>
 */
class KriFactory extends Factory
{
    protected $model = Kri::class;

    public function definition(): array
    {
        return [
            'code' => 'KRI-'.fake()->unique()->numberBetween(100, 999),
            'name' => 'Indikator '.fake()->unique()->words(2, true),
            'description' => null,
            'unit' => '%',
            'frequency' => KriFrequency::Monthly,
            'direction' => KriDirection::HigherWorse,
            'source' => null,
            'is_active' => true,
        ];
    }
}
