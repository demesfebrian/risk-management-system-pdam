<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domain\Users\Actions\UpdateAvatarAction;
use App\Domain\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AvatarRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('profile/edit', [
            'profile' => ['name' => $user->name, 'username' => $user->username, 'email' => $user->email, 'hasPhoto' => $user->avatar_path !== null],
            'limits' => ['photoKilobytes' => AvatarRequest::MAX_KILOBYTES],
            'urls' => ['update' => route('profile.avatar.update'), 'destroy' => route('profile.avatar.destroy')],
        ]);
    }

    public function update(AvatarRequest $request, UpdateAvatarAction $updateAvatar): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $updateAvatar->execute($user, $request->photo());

        return back()->with('status', __('auth.profile.flash.saved'));
    }

    public function destroy(Request $request, UpdateAvatarAction $updateAvatar): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $updateAvatar->execute($user, null);

        return back()->with('status', __('auth.profile.flash.removed'));
    }

    // Hanya pengguna yang sudah login yang boleh melihat foto; cache privat karena URL memuat versi file.
    public function show(User $user): StreamedResponse
    {
        $disk = Storage::disk(UpdateAvatarAction::DISK);
        abort_if($user->avatar_path === null || ! $disk->exists($user->avatar_path), 404);

        return $disk->response($user->avatar_path, null, [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
