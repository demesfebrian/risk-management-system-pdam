<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Exceptions;

use App\Domain\Assessments\Models\RiskAssessment;
use RuntimeException;

class AssessmentAlreadyExistsException extends RuntimeException
{
    public function __construct(public readonly RiskAssessment $existing)
    {
        parent::__construct('Risiko ini sudah memiliki penilaian pada periode tersebut.');
    }
}
