<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Contracts;

use App\Domain\Users\Models\User;
use App\Domain\Workflow\Enums\WorkflowState;
use App\Domain\Workflow\Models\Approval;
use Illuminate\Database\Eloquent\Relations\MorphMany;

// Dokumen yang melewati alur maker → approver (FR-WF-01). Diimplementasikan model Eloquent.
interface Approvable
{
    /**
     * @return MorphMany<Approval, covariant \Illuminate\Database\Eloquent\Model>
     */
    public function approvals(): MorphMany;

    // Null bila status dokumen berada di luar alur persetujuan (mis. risiko Closed).
    public function workflowState(): ?WorkflowState;

    public function applyWorkflowState(WorkflowState $state): void;

    public function makerId(): int;

    public function approverId(): int;

    public function workflowOrgUnitId(): int;

    // BR-05: dokumen pada periode tertutup tidak dapat diproses.
    public function isWorkflowLocked(): bool;

    public function ensureWorkflowOpen(): void;

    public function isMadeBy(User $user): bool;

    public function hasWorkflowHistory(): bool;

    public function workflowTitle(): string;

    // Halaman dokumen, untuk tautan di kotak tugas dan notifikasi.
    public function workflowUrl(): string;
}
