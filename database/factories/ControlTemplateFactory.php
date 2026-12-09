<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Assessments\Enums\ControlType;
use App\Domain\MasterData\Models\ControlTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ControlTemplate>
 */
class ControlTemplateFactory extends Factory
{
    protected $model = ControlTemplate::class;

    public function definition(): array
    {
        return [
            'code' => 'CT-'.fake()->unique()->numberBetween(100, 999),
            'name' => 'Kontrol '.fake()->unique()->words(2, true),
            'type' => ControlType::Preventive,
            'description' => null,
            'is_active' => true,
        ];
    }
}
