<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\MasterData\Models\RiskCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RiskCategory>
 */
class RiskCategoryFactory extends Factory
{
    protected $model = RiskCategory::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('CAT-###'),
            'name' => 'Kategori '.fake()->unique()->word(),
            'is_active' => true,
        ];
    }

    public function childOf(RiskCategory $parent): static
    {
        return $this->state(['parent_id' => $parent->id]);
    }
}
