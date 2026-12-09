<?php

declare(strict_types=1);

namespace App\Domain\Users\Actions;

class GeneratePasswordAction
{
    public const int LENGTH = 16;

    public function execute(): string
    {
        // Tanpa karakter yang mudah tertukar saat dibacakan admin ke pengguna (0/O, 1/l/I).
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%&*?';
        $max = strlen($alphabet) - 1;

        do {
            $password = '';
            for ($i = 0; $i < self::LENGTH; $i++) {
                $password .= $alphabet[random_int(0, $max)];
            }
        } while (! $this->isStrong($password));

        return $password;
    }

    private function isStrong(string $password): bool
    {
        return preg_match('/[A-Z]/', $password) === 1
            && preg_match('/[a-z]/', $password) === 1
            && preg_match('/\d/', $password) === 1
            && preg_match('/[^A-Za-z\d]/', $password) === 1;
    }
}
