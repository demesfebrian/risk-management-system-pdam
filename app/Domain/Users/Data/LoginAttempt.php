<?php

declare(strict_types=1);

namespace App\Domain\Users\Data;

use App\Domain\Users\Enums\LoginResult;
use App\Domain\Users\Models\User;

final readonly class LoginAttempt
{
    public function __construct(
        public LoginResult $result,
        public ?User $user = null,
    ) {
    }

    public function succeeded(): bool
    {
        return $this->result === LoginResult::Success;
    }
}
