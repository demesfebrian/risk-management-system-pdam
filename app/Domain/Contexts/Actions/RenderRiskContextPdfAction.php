<?php

declare(strict_types=1);

namespace App\Domain\Contexts\Actions;

use App\Domain\Contexts\Enums\RiskContextStatus;
use App\Domain\Contexts\Models\RiskContext;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\Reports\Support\PdfRenderer;

// FR-CTX-04: cetakan Formulir D.1. Persetujuannya elektronik, sehingga tidak ada kolom tanda tangan.
class RenderRiskContextPdfAction
{
    public function execute(RiskContext $context): string
    {
        return PdfRenderer::render('contexts.pdf', $this->viewData($context));
    }

    /**
     * @return array<string, mixed>
     */
    public function viewData(RiskContext $context): array
    {
        $context->loadMissing(['orgUnit', 'period', 'owner', 'creator', 'objectives', 'stakeholders', 'regulations']);

        return [
            'context' => $context,
            'matrix' => RiskMatrix::active()?->name,
            'approvals' => $context->approvals()->with('user.roles')->get(),
            'isApproved' => $context->status === RiskContextStatus::Approved,
            'timezone' => (string) config('app.display_timezone'),
        ];
    }
}
