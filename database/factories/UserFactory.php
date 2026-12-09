<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    // Hanya untuk test; tidak pernah dipakai seeder (OSR-03).
    public const string TEST_PASSWORD = 'test-password-123';

    protected static ?string $passwordHash = null;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$passwordHash ??= Hash::make(self::TEST_PASSWORD),
            'status' => UserStatus::Active,
            'must_change_password' => false,
            'password_changed_at' => now(),
            'failed_login_attempts' => 0,
        ];
    }

    public function mustChangePassword(): static
    {
        return $this->state(['must_change_password' => true]);
    }

    public function status(UserStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
