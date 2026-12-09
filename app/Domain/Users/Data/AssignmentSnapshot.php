<?php

declare(strict_types=1);

namespace App\Domain\Users\Data;

use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Users\Models\User;

// Peran dan unit tersimpan di tabel pivot yang tidak memicu event model, sehingga dicatat ke audit secara eksplisit.
final readonly class AssignmentSnapshot
{
    /**
     * @param  list<string>  $roles
     * @param  list<string>  $orgUnits
     */
    public function __construct(public array $roles, public array $orgUnits)
    {
    }

    public static function empty(): self
    {
        return new self([], []);
    }

    public static function of(User $user): self
    {
        $roles = $user->roles()->pluck('name')->sort()->values()->all();
        $orgUnits = $user->orgUnits()->pluck('code')->sort()->values()->all();

        return new self($roles, $orgUnits);
    }

    public function auditChangesSince(self $before, User $user): void
    {
        $old = [];
        $new = [];

        foreach (['roles' => 'roles', 'org_units' => 'orgUnits'] as $field => $property) {
            if ($before->{$property} !== $this->{$property}) {
                $old[$field] = $before->{$property};
                $new[$field] = $this->{$property};
            }
        }

        if ($new !== []) {
            $user->recordAudit(AuditEvent::Updated, $old, $new);
        }
    }
}
