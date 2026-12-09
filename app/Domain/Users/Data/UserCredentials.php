<?php

declare(strict_types=1);

namespace App\Domain\Users\Data;

use App\Domain\Users\Models\User;

// Password plaintext hanya hidup di objek ini untuk ditampilkan sekali ke Super Admin; tidak pernah disimpan.
final readonly class UserCredentials
{
    public function __construct(
        public User $user,
        #[\SensitiveParameter] public string $password,
    ) {
    }
}
