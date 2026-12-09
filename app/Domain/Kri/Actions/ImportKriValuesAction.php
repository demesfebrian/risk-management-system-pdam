<?php

declare(strict_types=1);

namespace App\Domain\Kri\Actions;

use App\Domain\Kri\Data\KriImportResult;
use App\Domain\Kri\Enums\KriStatus;
use App\Domain\Kri\Exceptions\KriImportFailedException;
use App\Domain\Kri\Models\KriValue;
use App\Domain\Notifications\Actions\NotifyKriBreachAction;
use App\Domain\Users\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

// FR-KRI-03: semua nilai disimpan dalam satu transaksi; satu baris gagal berarti tidak ada nilai yang tersimpan.
// Dijalankan langsung (tanpa queue) karena tiap baris hanya satu upsert kecil.
class ImportKriValuesAction
{
    public function __construct(
        private readonly RecordKriValueAction $recordValue,
        private readonly NotifyKriBreachAction $notifyBreach,
    ) {
    }

    /**
     * @return array{created: int, corrected: int, statuses: array<string, int>}
     */
    public function execute(User $user, KriImportResult $result): array
    {
        if (! $result->isValid() || $result->rows === []) {
            throw new LogicException('Hanya file impor yang seluruh barisnya valid yang boleh diproses.');
        }

        // Per KRI hanya periode terbaru dalam file yang dinilai untuk notifikasi (FR-KRI-04).
        /** @var array<int, array{value: KriValue, changed: bool}> $latest */
        $latest = [];

        $summary = DB::transaction(function () use ($user, $result, &$latest): array {
            $summary = ['created' => 0, 'corrected' => 0, 'statuses' => array_fill_keys(array_column(KriStatus::cases(), 'value'), 0)];

            foreach ($result->rows as $row) {
                $riskKri = $row->riskKri->fresh(['risk', 'kri']);

                if ($riskKri === null || ! $user->can('recordValue', $riskKri)) {
                    throw new KriImportFailedException(__('kri.import.errors.row_failed', ['row' => $row->row, 'message' => __('kri.import.errors.not_allowed')]));
                }

                try {
                    $kriValue = $this->recordValue->execute($riskKri, $row->date, $row->value, $row->note, $user, notify: false);
                } catch (InvalidArgumentException|LogicException $e) {
                    throw new KriImportFailedException(__('kri.import.errors.row_failed', ['row' => $row->row, 'message' => $e->getMessage()]));
                }

                $summary[$kriValue->wasRecentlyCreated ? 'created' : 'corrected']++;
                $summary['statuses'][$kriValue->status->value]++;

                $current = $latest[$riskKri->id] ?? null;
                if ($current === null || $kriValue->period_start->greaterThan($current['value']->period_start)) {
                    $latest[$riskKri->id] = ['value' => $kriValue, 'changed' => RecordKriValueAction::statusChanged($kriValue)];
                }
            }

            return $summary;
        });

        foreach ($latest as $item) {
            $this->notifyBreach->execute($item['value'], $item['changed']);
        }

        return $summary;
    }
}
