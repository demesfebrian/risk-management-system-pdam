<?php

declare(strict_types=1);

namespace App\Domain\Kri\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\Kri\Enums\KriStatus;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $risk_kri_id
 * @property CarbonImmutable $period_start
 * @property string $value
 * @property KriStatus $status
 * @property ?string $note
 * @property int $created_by
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read RiskKri $riskKri
 * @property-read User $creator
 */
class KriValue extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return [
            'period_start' => 'immutable_date',
            'value' => 'decimal:4',
            'status' => KriStatus::class,
        ];
    }

    public function auditLabel(): ?string
    {
        $this->loadMissing('riskKri.risk', 'riskKri.kri');

        return $this->riskKri->workflowTitle().' · '.$this->periodLabel();
    }

    public function periodLabel(): string
    {
        $this->loadMissing('riskKri.kri');

        return $this->riskKri->kri->frequency->periodLabel($this->period_start);
    }

    /**
     * @return BelongsTo<RiskKri, $this>
     */
    public function riskKri(): BelongsTo
    {
        return $this->belongsTo(RiskKri::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
