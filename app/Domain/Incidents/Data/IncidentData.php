<?php

declare(strict_types=1);

namespace App\Domain\Incidents\Data;

use Carbon\CarbonImmutable;

final readonly class IncidentData
{
    public function __construct(
        public string $title,
        public string $description,
        public string $cause,
        public int $orgUnitId,
        public int $typeId,
        public int $categoryId,
        public ?int $riskId,
        public CarbonImmutable $occurredAt,
        public CarbonImmutable $discoveredAt,
        public string $potentialLoss,
        public string $actualLoss,
        public string $recoveryAmount,
        public int $verifierId,
        public ?string $location = null,
        public ?string $immediateAction = null,
        public ?string $disruptionHours = null,
        public ?int $affectedCustomers = null,
        public ?string $occurredTime = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'cause' => $this->cause,
            'org_unit_id' => $this->orgUnitId,
            'incident_type_id' => $this->typeId,
            'risk_category_id' => $this->categoryId,
            'risk_id' => $this->riskId,
            'occurred_at' => $this->occurredAt,
            'occurred_time' => $this->occurredTime,
            'discovered_at' => $this->discoveredAt,
            'potential_loss' => $this->potentialLoss,
            'actual_loss' => $this->actualLoss,
            'recovery_amount' => $this->recoveryAmount,
            'verifier_id' => $this->verifierId,
            'location' => $this->location,
            'immediate_action' => $this->immediateAction,
            'disruption_hours' => $this->disruptionHours,
            'affected_customers' => $this->affectedCustomers,
        ];
    }

    // FR-LE-02: kerugian bersih = kerugian aktual dikurangi pemulihan.
    public function netLoss(): string
    {
        return self::fromCents(self::cents($this->actualLoss) - self::cents($this->recoveryAmount));
    }

    // Rupiah dihitung dalam sen bilangan bulat agar tidak ada galat pembulatan float.
    public static function cents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', ltrim($amount, '-')), 2, '');
        $cents = ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');

        return str_starts_with($amount, '-') ? -$cents : $cents;
    }

    public static function fromCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $cents = abs($cents);

        return sprintf('%s%d.%02d', $sign, intdiv($cents, 100), $cents % 100);
    }
}
