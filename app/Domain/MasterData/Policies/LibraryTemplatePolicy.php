<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Policies;

use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Model;

// FR-MD-06: pustaka risiko dan kontrol dikelola Risk Admin seperti data master lain.
class LibraryTemplatePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permission::MasterDataView->value);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }

    public function update(User $actor, Model $template): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }

    public function delete(User $actor, Model $template): bool
    {
        return $actor->can(Permission::MasterDataManage->value);
    }
}
