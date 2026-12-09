<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domain\Users\Actions\ChangePasswordAction;
use App\Domain\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PasswordController extends Controller
{
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('auth/change-password', [
            'updateUrl' => route('password.update'),
            'reason' => match (true) {
                $user->must_change_password => 'first_login',
                $user->passwordExpired() => 'expired',
                default => null,
            },
        ]);
    }

    public function update(ChangePasswordRequest $request, ChangePasswordAction $changePassword): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $changePassword->execute($user, $request->string('password')->toString());
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', __('auth.password_changed'));
    }
}
