<?php

declare(strict_types=1);

namespace App\Domain\Risks\Actions;

use App\Domain\Risks\Data\RiskImportResult;
use App\Domain\Risks\Enums\RiskImportStatus;
use App\Domain\Risks\Jobs\ProcessRiskImport;
use App\Domain\Risks\Models\RiskImport;
use App\Domain\Users\Models\User;
use Illuminate\Support\Str;
use LogicException;

// FR-RR-05, NFR-01: penyimpanan massal dijalankan di queue worker agar layar pengguna tidak tertahan.
class QueueRiskImportAction
{
    public function execute(User $user, string $originalName, RiskImportResult $result, ?string $ip, ?string $userAgent): RiskImport
    {
        if (! $result->isValid() || $result->rows === []) {
            throw new LogicException('Hanya file impor yang seluruh barisnya valid yang boleh diproses.');
        }

        $import = RiskImport::create([
            'user_id' => $user->id,
            'original_name' => Str::limit($originalName, 255, ''),
            'status' => RiskImportStatus::Pending,
            'row_count' => count($result->rows),
            'payload' => array_map(fn (array $row): array => ['row' => $row['row'], 'data' => $row['data']->toPayload(), 'assessment' => $row['assessment']?->toPayload()], $result->rows),
            'ip_address' => $ip,
            'user_agent' => $userAgent !== null ? Str::limit($userAgent, 500, '') : null,
        ]);

        ProcessRiskImport::dispatch($import->id)->afterCommit();

        return $import;
    }
}
