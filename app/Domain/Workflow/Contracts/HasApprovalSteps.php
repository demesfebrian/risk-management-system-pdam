<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Contracts;

use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Collection;

// Dokumen yang tahap persetujuannya lebih dari satu. Selama tahap berjalan status tetap Submitted;
// setiap applyWorkflowState() mengembalikan dokumen ke tahap pertama.
interface HasApprovalSteps
{
    public function currentApprovalStep(): int;

    public function approvalStepCount(): int;

    // Termasuk pemeriksaan permission, karena tiap tahap dipegang peran yang berbeda.
    public function isApproverForCurrentStep(User $user): bool;

    public function advanceApprovalStep(): void;

    /**
     * Pengguna yang dapat bertindak pada tahap berjalan, untuk notifikasi (FR-NT-01).
     *
     * @return Collection<int, User>
     */
    public function approversForCurrentStep(): Collection;
}
