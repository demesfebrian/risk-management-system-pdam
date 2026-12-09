<?php

declare(strict_types=1);

namespace App\Domain\Audit\Actions;

use App\Domain\Audit\Enums\SecurityEvent;
use App\Domain\Audit\Models\SecurityLog;
use App\Domain\Users\Models\User;
use Illuminate\Support\Str;

class RecordSecurityEventAction
{
    public function execute(
        SecurityEvent $event,
        ?User $user = null,
        ?string $username = null,
        ?User $actor = null,
    ): SecurityLog {
        $request = request();

        return SecurityLog::create([
            'user_id' => $user?->id,
            'actor_id' => $actor?->id,
            'username' => Str::limit($username ?? $user->username ?? '', 50, '') ?: null,
            'event' => $event,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, '') ?: null,
        ]);
    }
}
