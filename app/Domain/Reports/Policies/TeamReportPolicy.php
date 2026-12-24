<?php

declare(strict_types=1);

namespace App\Domain\Reports\Policies;

use App\Domain\Reports\Models\TeamReport;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Models\User;

// FR-RP-08. Laporan memuat data seluruh unit, jadi hanya dibaca oleh yang memang boleh melihat semua unit (FR-UM-06).
class TeamReportPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permission::RisksViewAll->value);
    }

    public function view(User $actor, TeamReport $report): bool
    {
        return $this->viewAny($actor) && ($report->isPublished() || $this->create($actor));
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permission::ReportsPublish->value) && $this->viewAny($actor);
    }

    public function edit(User $actor, TeamReport $report): bool
    {
        return $this->create($actor) && ! $report->isPublished();
    }

    public function delete(User $actor, TeamReport $report): bool
    {
        return $this->edit($actor, $report);
    }

    public function publish(User $actor, TeamReport $report): bool
    {
        return $this->edit($actor, $report) && $report->hasEnded();
    }

    // Kemampuan "update" dipakai modul lampiran: hasil pindai bertanda tangan hanya melekat pada laporan yang sudah terbit.
    public function update(User $actor, TeamReport $report): bool
    {
        return $this->create($actor) && $report->isPublished();
    }
}
