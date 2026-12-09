<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\MasterData\Models\RiskTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RiskTemplate>
 */
class RiskTemplateFactory extends Factory
{
    protected $model = RiskTemplate::class;

    public function definition(): array
    {
        return [
            'code' => 'RT-'.fake()->unique()->numberBetween(100, 999),
            'title' => 'Risiko '.fake()->unique()->words(2, true),
            'description' => null,
            'risk_category_id' => null,
            'causes' => ['Penyebab contoh'],
            'impacts' => ['Dampak contoh'],
            'is_active' => true,
        ];
    }
}
