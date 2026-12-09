<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Users\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// FR-UM-03 dan FR-UM-07: password awal dan password berumur 90 hari wajib diganti sebelum memakai aplikasi.
class EnsurePasswordIsCurrent
{
    private const array ALLOWED_ROUTES = ['password.edit', 'password.update', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->needsPasswordChange() && ! $request->routeIs(...self::ALLOWED_ROUTES)) {
            return redirect()->route('password.edit');
        }

        return $next($request);
    }
}
