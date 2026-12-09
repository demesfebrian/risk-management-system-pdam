<?php

declare(strict_types=1);

namespace App\Domain\Users\Actions;

use App\Domain\Users\Models\User;
use Illuminate\Support\Str;

// FR-UM-02: username dibentuk dari nama (mis. "budi.santoso"), diberi angka bila sudah dipakai.
class GenerateUsernameAction
{
    private const int MAX_LENGTH = 30;

    public function execute(string $name, ?int $ignoreUserId = null): string
    {
        $base = $this->baseFromName($name);
        $candidate = $base;
        $suffix = 2;

        while ($this->taken($candidate, $ignoreUserId)) {
            $candidate = Str::limit($base, self::MAX_LENGTH - strlen((string) $suffix), '').$suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function baseFromName(string $name): string
    {
        $base = '';

        foreach (explode('.', Str::slug($name, '.')) as $word) {
            if ($word === '') {
                continue;
            }

            $next = $base === '' ? $word : $base.'.'.$word;

            if (strlen($next) > self::MAX_LENGTH) {
                break;
            }

            $base = $next;
        }

        if ($base === '') {
            $base = Str::limit(Str::slug($name, ''), self::MAX_LENGTH, '');
        }

        return $base !== '' ? $base : 'user';
    }

    private function taken(string $username, ?int $ignoreUserId): bool
    {
        return User::query()
            ->where('username', $username)
            ->when($ignoreUserId !== null, fn ($query) => $query->whereKeyNot($ignoreUserId))
            ->exists();
    }
}
