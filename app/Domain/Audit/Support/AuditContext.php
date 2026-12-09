<?php

declare(strict_types=1);

namespace App\Domain\Audit\Support;

use App\Domain\Users\Models\User;
use Closure;

// Proses di queue tidak punya sesi login maupun request asli; konteks ini membawa pengguna dan IP yang memicunya
// agar audit trail tetap mencatat pelaku sebenarnya (FR-AT-01).
final class AuditContext
{
    /** @var array{user: User, ip: ?string, user_agent: ?string}|null */
    private static ?array $current = null;

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function runAs(User $user, ?string $ip, ?string $userAgent, Closure $callback): mixed
    {
        $previous = self::$current;
        self::$current = ['user' => $user, 'ip' => $ip, 'user_agent' => $userAgent];

        try {
            return $callback();
        } finally {
            self::$current = $previous;
        }
    }

    /**
     * @return array{user: User, ip: ?string, user_agent: ?string}|null
     */
    public static function current(): ?array
    {
        return self::$current;
    }
}
