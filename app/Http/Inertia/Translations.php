<?php

declare(strict_types=1);

namespace App\Http\Inertia;

// Halaman React memakai file lang Laravel yang sama dengan Blade, dikirim per grup agar payload tetap kecil.
final class Translations
{
    /**
     * @param  list<string>  $groups
     * @return array<string, mixed>
     */
    public static function groups(array $groups): array
    {
        $translations = [];

        foreach ($groups as $group) {
            $lines = trans($group);
            $translations[$group] = is_array($lines) ? $lines : [];
        }

        return $translations;
    }
}
