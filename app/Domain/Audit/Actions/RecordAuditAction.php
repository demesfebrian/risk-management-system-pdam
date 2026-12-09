<?php

declare(strict_types=1);

namespace App\Domain\Audit\Actions;

use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Audit\Support\AuditContext;
use App\Domain\Users\Models\User;
use Illuminate\Support\Str;

// FR-AT-01: pengguna, waktu, IP, nilai lama, dan nilai baru.
class RecordAuditAction
{
    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function execute(
        AuditEvent $event,
        string $auditableType,
        int $auditableId,
        ?string $auditableLabel,
        ?array $oldValues,
        ?array $newValues,
    ): AuditLog {
        $request = request();
        $context = AuditContext::current();
        $actor = $context['user'] ?? auth()->user();
        $ip = $context !== null ? $context['ip'] : $request->ip();
        $userAgent = $context !== null ? $context['user_agent'] : $request->userAgent();

        return AuditLog::create([
            'user_id' => $actor instanceof User ? $actor->id : null,
            'username' => $actor instanceof User ? Str::limit($actor->username, 50, '') : null,
            'event' => $event,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'auditable_label' => $auditableLabel !== null ? Str::limit($auditableLabel, 255, '') : null,
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'ip_address' => $ip,
            'user_agent' => Str::limit((string) $userAgent, 500, '') ?: null,
        ]);
    }
}
