<?php

declare(strict_types=1);

namespace App\Domain\Reports\Policies;

use App\Domain\Reports\Models\GeneratedReport;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;

class GeneratedReportPolicy
{
    // FR-RP-05: setiap pengguna yang dapat melihat risiko; isi laporan tetap dibatasi unit kerjanya (FR-UM-06).
    public function create(User $actor): bool
    {
        return $actor->can(Permission::RisksView->value);
    }

    // File laporan memuat data sesuai hak pembuatnya, jadi hanya pembuatnya yang boleh mengunduh.
    public function view(User $actor, GeneratedReport $report): bool
    {
        return $report->user_id === $actor->id && $actor->can(Permission::RisksView->value);
    }
}
