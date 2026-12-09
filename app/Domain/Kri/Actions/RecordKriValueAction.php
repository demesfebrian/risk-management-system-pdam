<?php

declare(strict_types=1);

namespace App\Domain\Kri\Actions;

use App\Domain\Kri\Models\KriValue;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Notifications\Actions\NotifyKriBreachAction;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

// FR-KRI-03: nilai periode yang sudah ada ditimpa sebagai koreksi; nilai lama tetap tercatat di audit trail.
class RecordKriValueAction
{
    public function __construct(private readonly NotifyKriBreachAction $notifyBreach)
    {
    }

    // $notify false dipakai impor massal, yang mengirim satu notifikasi per KRI setelah seluruh file tersimpan.
    public function execute(RiskKri $riskKri, CarbonImmutable $date, string $value, ?string $note, User $actor, bool $notify = true): KriValue
    {
        if (! $riskKri->acceptsValues()) {
            throw new LogicException('Nilai hanya dapat dicatat pada KRI yang sudah disetujui.');
        }

        if (! is_numeric($value)) {
            throw new InvalidArgumentException('Nilai KRI harus berupa angka.');
        }

        $periodStart = $riskKri->kri->frequency->periodStart($date);

        if ($periodStart->greaterThan(RiskKri::today())) {
            throw new InvalidArgumentException('Nilai untuk periode yang belum dimulai tidak dapat dicatat.');
        }

        $kriValue = DB::transaction(function () use ($riskKri, $periodStart, $value, $note, $actor): KriValue {
            $kriValue = KriValue::query()
                ->where('risk_kri_id', $riskKri->id)
                ->whereDate('period_start', $periodStart->toDateString())
                ->lockForUpdate()
                ->first() ?? new KriValue();

            if (! $kriValue->exists) {
                $kriValue->risk_kri_id = $riskKri->id;
                $kriValue->period_start = $periodStart;
                $kriValue->created_by = $actor->id;
            }

            $kriValue->value = number_format((float) $value, 4, '.', '');
            $kriValue->status = $riskKri->evaluate((float) $value);
            $kriValue->note = $note;
            $kriValue->save();

            return $kriValue;
        });

        if ($notify) {
            $statusChanged = self::statusChanged($kriValue);
            DB::afterCommit(fn () => $this->notifyBreach->execute($kriValue, $statusChanged));
        }

        return $kriValue;
    }

    public static function statusChanged(KriValue $kriValue): bool
    {
        return $kriValue->wasRecentlyCreated || $kriValue->wasChanged('status');
    }
}
