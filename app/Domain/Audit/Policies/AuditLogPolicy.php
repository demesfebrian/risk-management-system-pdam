<?php

declare(strict_types=1);

namespace App\Domain\Audit\Policies;

use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;

// FR-AT-03: tidak ada aksi ubah atau hapus; hanya hak lihat.
class AuditLogPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permission::AuditView->value);
    }
}
