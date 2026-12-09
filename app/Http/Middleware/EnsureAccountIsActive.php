<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Akun yang dikunci atau dinonaktifkan Super Admin langsung kehilangan sesi aktifnya.
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->status !== UserStatus::Active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['username' => __('auth.account_'.$user->status->value)]);
        }

        return $next($request);
    }
}
