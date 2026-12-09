<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Notifications;

use App\Domain\Kri\Models\RiskKri;
use App\Domain\Notifications\Support\NotificationText;
use Carbon\CarbonImmutable;

// FR-KRI-06: nilai periode yang sudah berakhir belum dicatat.
class KriValueMissingNotification extends RmsNotification
{
    public function __construct(
        public readonly RiskKri $riskKri,
        public readonly CarbonImmutable $periodStart,
    ) {
    }

    public function kind(): string
    {
        return 'kri.missing';
    }

    public function title(): string
    {
        return NotificationText::make('kri_missing.title', ['kri' => $this->riskKri->kri->code, 'risk' => $this->riskKri->risk->code]);
    }

    public function body(): string
    {
        return NotificationText::make('kri_missing.body', [
            'kri' => $this->riskKri->kri->name,
            'risk' => $this->riskKri->risk->code,
            'period' => $this->riskKri->kri->frequency->periodLabel($this->periodStart),
        ]);
    }

    public function url(): string
    {
        return route('kri.show', $this->riskKri);
    }
}
