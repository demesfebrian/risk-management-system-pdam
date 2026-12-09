<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Users\Models\User;
use App\Http\Inertia\Translations;
use App\Http\Presenters\Present;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

// FR-NT-01: daftar notifikasi milik pengguna sendiri; tidak ada akses ke notifikasi orang lain.
class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->actor($request);
        $filter = $request->string('filter')->toString() === 'unread' ? 'unread' : 'all';
        $unread = $user->unreadNotifications()->count();

        $notifications = ($filter === 'unread' ? $user->unreadNotifications() : $user->notifications())
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('notifications/index', [
            'pageTranslations' => Translations::groups(['notifications']),
            'filter' => $filter,
            'unread' => $unread,
            'notifications' => [
                'data' => $notifications->getCollection()->map(fn (DatabaseNotification $notification): array => [
                    'id' => $notification->id,
                    'title' => (string) ($notification->data['title'] ?? ''),
                    'body' => (string) ($notification->data['body'] ?? ''),
                    'at' => Present::dateTime($notification->created_at),
                    'unread' => $notification->read_at === null,
                    'urls' => [
                        'open' => route('notifications.open', $notification->id),
                        'read' => route('notifications.read', $notification->id),
                    ],
                ])->all(),
                'meta' => Present::pagination($notifications),
            ],
            'urls' => ['index' => route('notifications.index'), 'readAll' => route('notifications.read-all')],
        ]);
    }

    public function open(Request $request, string $notification): SymfonyResponse
    {
        $record = $this->find($request, $notification);
        $record->markAsRead();

        $url = (string) ($record->data['url'] ?? '');

        // Hanya tautan ke aplikasi ini yang diikuti agar data notifikasi tidak bisa dipakai untuk open redirect.
        // Muat ulang penuh karena tujuannya bisa halaman yang belum dimigrasi ke Inertia (ADR 0002).
        return Inertia::location(str_starts_with($url, url('/').'/') || $url === url('/') ? $url : route('notifications.index'));
    }

    public function read(Request $request, string $notification): RedirectResponse
    {
        $this->find($request, $notification)->markAsRead();

        return back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $this->actor($request)->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }

    private function find(Request $request, string $id): DatabaseNotification
    {
        $notification = $this->actor($request)->notifications()->whereKey($id)->first();
        abort_unless($notification instanceof DatabaseNotification, 404);

        return $notification;
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
