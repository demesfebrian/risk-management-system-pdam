<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Notifications;

use App\Domain\Kri\Models\KriValue;
use App\Domain\Kri\Support\KriNumber;
use App\Domain\Notifications\Support\NotificationText;

// FR-KRI-04: nilai periode terbaru masuk zona Kuning atau Merah.
class KriBreachNotification extends RmsNotification
{
    public function __construct(public readonly KriValue $kriValue)
    {
    }

    public function kind(): string
    {
        return 'kri.breach';
    }

    public function title(): string
    {
        $riskKri = $this->kriValue->riskKri;

        return NotificationText::make('kri_breach.title', [
            'kri' => $riskKri->kri->code,
            'risk' => $riskKri->risk->code,
            'status' => $this->kriValue->status->label(),
        ]);
    }

    public function body(): string
    {
        $riskKri = $this->kriValue->riskKri;
        $unit = $riskKri->kri->unit;

        return NotificationText::make('kri_breach.body', [
            'kri' => $riskKri->kri->name,
            'risk' => $riskKri->risk->code,
            'period' => $this->kriValue->periodLabel(),
            'value' => trim(KriNumber::format($this->kriValue->value).' '.$unit),
            'status' => $this->kriValue->status->label(),
            'yellow' => trim(KriNumber::format($riskKri->yellow_threshold).' '.$unit),
            'red' => trim(KriNumber::format($riskKri->red_threshold).' '.$unit),
        ]);
    }

    public function url(): string
    {
        return route('kri.show', $this->kriValue->risk_kri_id);
    }
}
