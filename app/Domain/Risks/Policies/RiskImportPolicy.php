<?php

declare(strict_types=1);

namespace App\Domain\Risks\Policies;

use App\Domain\Risks\Models\Risk;
use App\Domain\Risks\Models\RiskImport;
use App\Domain\Users\Models\User;

class RiskImportPolicy
{
    // FR-RR-05: impor adalah input risiko massal, jadi hanya maker (Risk Officer) dengan unit kerja.
    public function create(User $actor): bool
    {
        return $actor->can('create', Risk::class);
    }

    public function view(User $actor, RiskImport $import): bool
    {
        return $import->user_id === $actor->id;
    }
}
