<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\MasterData\Support\Branding;
use App\Domain\MasterData\Support\ColorContrast;
use App\Domain\Notifications\Support\NotificationLink;
use App\Domain\Users\Models\User;
use App\Http\Inertia\Translations;
use App\Http\Presenters\Navigation;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Inertia\Middleware;

// Data bersama untuk semua halaman Inertia (ADR 0002).
class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'inertia';

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $user = $user instanceof User ? $user : null;

        return [
            ...parent::share($request),
            'organization' => $this->organization(),
            'auth' => [
                'user' => $user === null ? null : [
                    'name' => $user->name,
                    'username' => $user->username,
                    'initials' => $user->initials(),
                    'avatarUrl' => $user->avatarUrl(),
                ],
            ],
            'navigation' => fn (): array => $user === null ? [] : $this->navigation($request, $user),
            'notifications' => function () use ($user): array {
                $unread = $user?->unreadNotifications()->count() ?? 0;

                return [
                    'unread' => $unread,
                    'label' => $unread > 0 ? trans_choice('notifications.bell.unread', $unread, ['count' => $unread]) : __('notifications.bell.none'),
                    'recent' => $user === null ? [] : $user->notifications()->limit(10)->get()->map(fn (DatabaseNotification $notification): array => [
                        'id' => $notification->id,
                        'title' => (string) ($notification->data['title'] ?? ''),
                        'createdAt' => $notification->created_at?->toIso8601String(),
                        'readAt' => $notification->read_at?->toIso8601String(),
                        'href' => NotificationLink::resolve($notification),
                        'readUrl' => route('notifications.read', $notification->id),
                    ])->all(),
                    'readAllUrl' => route('notifications.read-all'),
                ];
            },
            'accountUrls' => [
                'logout' => route('logout'),
                'passwordEdit' => route('password.edit'),
                'profile' => route('profile.edit'),
                'notifications' => route('notifications.index'),
            ],
            'flash' => [
                'status' => fn (): ?string => $request->session()->get('status'),
                'error' => fn (): ?string => $request->session()->get('error'),
            ],
            'translations' => fn (): array => Translations::groups(['app', 'auth']),
        ];
    }

    /**
     * @return array{name: string, shortName: string, logoUrl: ?string, primaryColor: ?string, primaryForeground: ?string}
     */
    private function organization(): array
    {
        $branding = Branding::current();

        return [
            'name' => $branding->name,
            'shortName' => $branding->shortName,
            'logoUrl' => $branding->logoPath === null ? null : route('branding.logo', ['v' => $branding->logoVersion]),
            'primaryColor' => $branding->primaryColor,
            'primaryForeground' => $branding->primaryColor === null ? null : ColorContrast::foregroundFor($branding->primaryColor),
        ];
    }

    /**
     * @return list<array{title: ?string, items: list<array{label: string, icon: string, href: string, active: bool}>}>
     */
    private function navigation(Request $request, User $user): array
    {
        return array_map(fn (array $section): array => [
            'title' => $section['title'] !== null ? __($section['title']) : null,
            'items' => array_map(fn (array $item): array => [
                'label' => __($item['label']),
                'icon' => $item['icon'],
                'href' => route($item['route']),
                'active' => $request->routeIs($item['route'], Str::beforeLast($item['route'], '.').'.*'),
            ], $section['items']),
        ], Navigation::visibleSections($user));
    }
}
