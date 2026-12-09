<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domain\Audit\Actions\RecordSecurityEventAction;
use App\Domain\Audit\Enums\SecurityEvent;
use App\Domain\Users\Actions\AttemptLoginAction;
use App\Domain\Users\Enums\LoginResult;
use App\Domain\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('auth/login', ['storeUrl' => route('login.store')]);
    }

    public function store(LoginRequest $request, AttemptLoginAction $attemptLogin): RedirectResponse
    {
        $attempt = $attemptLogin->execute($request->string('username')->toString(), $request->string('password')->toString());

        if (! $attempt->succeeded() || $attempt->user === null) {
            throw ValidationException::withMessages([
                'username' => match ($attempt->result) {
                    LoginResult::LockedOut, LoginResult::TemporarilyLocked => __('auth.locked_out', [
                        'minutes' => AttemptLoginAction::LOCKOUT_MINUTES,
                    ]),
                    LoginResult::Locked => __('auth.account_locked'),
                    LoginResult::Inactive => __('auth.account_inactive'),
                    default => __('auth.failed'),
                },
            ]);
        }

        Auth::guard('web')->login($attempt->user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request, RecordSecurityEventAction $recordEvent): RedirectResponse
    {
        $user = $request->user();

        if ($user instanceof User) {
            $recordEvent->execute(SecurityEvent::Logout, user: $user, actor: $user);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
