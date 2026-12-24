<?php

declare(strict_types=1);

namespace App\Domain\Kri\Actions;

use App\Domain\Kri\Models\Kri;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Models\User;
use LogicException;

class AssignKriAction
{
    public function execute(Risk $risk, Kri $kri, ?string $yellow, ?string $red, User $creator, ?int $responsibleId = null): RiskKri
    {
        if (in_array($risk->status, [RiskStatus::Closed, RiskStatus::Rejected], true)) {
            throw new LogicException("Risiko {$risk->code} sudah ditutup atau ditolak sehingga tidak dipantau.");
        }

        if (! $kri->is_active) {
            throw new LogicException("KRI {$kri->code} tidak aktif.");
        }

        if (RiskKri::query()->where('risk_id', $risk->id)->where('kri_id', $kri->id)->exists()) {
            throw new LogicException("KRI {$kri->code} sudah dipasang pada risiko {$risk->code}.");
        }

        EnsureValidThresholds::check($kri->direction, $yellow, $red);

        $riskKri = new RiskKri(['yellow_threshold' => $yellow, 'red_threshold' => $red, 'responsible_id' => $responsibleId]);
        $riskKri->risk()->associate($risk);
        $riskKri->kri()->associate($kri);
        $riskKri->created_by = $creator->id;
        $riskKri->save();

        return $riskKri;
    }
}
