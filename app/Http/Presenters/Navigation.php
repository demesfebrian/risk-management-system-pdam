<?php

declare(strict_types=1);

namespace App\Http\Presenters;

use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\Route;

class Navigation
{
    /**
     * Item hanya tampil bila route-nya terdaftar dan pengguna memiliki permission-nya.
     *
     * @return list<array{title: ?string, items: list<array{label: string, icon: string, route: string}>}>
     */
    public static function visibleSections(?User $user): array
    {
        /** @var list<array{title: ?string, items: list<array{label: string, icon: string, route: string, permission: ?string}>}> $config */
        $config = config('navigation', []);
        $sections = [];

        foreach ($config as $section) {
            $items = [];

            foreach ($section['items'] as $item) {
                if (! Route::has($item['route'])) {
                    continue;
                }

                if ($item['permission'] !== null && ($user === null || ! $user->canAny(explode('|', $item['permission'])))) {
                    continue;
                }

                $items[] = ['label' => $item['label'], 'icon' => $item['icon'], 'route' => $item['route']];
            }

            if ($items !== []) {
                $sections[] = ['title' => $section['title'], 'items' => $items];
            }
        }

        return $sections;
    }
}
