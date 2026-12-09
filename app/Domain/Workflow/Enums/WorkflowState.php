<?php

declare(strict_types=1);

namespace App\Domain\Workflow\Enums;

// Nilai sama dengan status dokumen (RiskStatus, AssessmentStatus) sehingga dapat dipetakan langsung.
enum WorkflowState: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Returned = 'returned';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
