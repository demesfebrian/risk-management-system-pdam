<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\MasterData\Models\ProcessArea;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProcessArea>
 */
class ProcessAreaFactory extends Factory
{
    protected $model = ProcessArea::class;

    public function definition(): array
    {
        return [
            'name' => 'Area '.fake()->unique()->words(2, true),
            'scope' => null,
            'is_active' => true,
        ];
    }
}
