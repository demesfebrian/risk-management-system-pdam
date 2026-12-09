<?php

declare(strict_types=1);

namespace App\Domain\Risks\Jobs;

use App\Domain\Risks\Actions\RunRiskImportAction;
use App\Domain\Risks\Enums\RiskImportStatus;
use App\Domain\Risks\Models\RiskImport;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ProcessRiskImport implements ShouldQueue
{
    use Queueable;

    // Impor tidak diulang otomatis; pengguna mengunggah ulang setelah melihat alasan kegagalannya.
    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public readonly int $importId)
    {
    }

    public function handle(RunRiskImportAction $runImport): void
    {
        $import = RiskImport::find($this->importId);

        if ($import !== null) {
            $runImport->execute($import);
        }
    }

    public function failed(?Throwable $exception): void
    {
        RiskImport::query()
            ->whereKey($this->importId)
            ->whereIn('status', [RiskImportStatus::Pending, RiskImportStatus::Processing])
            ->update([
                'status' => RiskImportStatus::Failed,
                'error' => __('risks.import.errors.unexpected'),
                'payload' => null,
                'finished_at' => now(),
            ]);
    }
}
