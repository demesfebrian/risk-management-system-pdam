<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Models;

use App\Domain\Assessments\Enums\ScoreType;
use App\Domain\Audit\Concerns\Auditable;
use App\Domain\MasterData\Models\RiskLevel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $risk_assessment_id
 * @property ScoreType $type
 * @property int $likelihood
 * @property int $impact
 * @property int $score
 * @property string $level_name
 * @property string $level_color
 * @property string $justification
 */
#[Fillable(['type', 'likelihood', 'impact', 'score', 'level_name', 'level_color', 'justification'])]
class RiskAssessmentScore extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return [
            'type' => ScoreType::class,
            'likelihood' => 'integer',
            'impact' => 'integer',
            'score' => 'integer',
        ];
    }

    public function auditLabel(): ?string
    {
        return $this->type->label().' '.__('master-data.matrix.axis.likelihood').' '.$this->likelihood.', '.__('master-data.matrix.axis.impact').' '.$this->impact;
    }

    /**
     * @return BelongsTo<RiskAssessment, $this>
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(RiskAssessment::class, 'risk_assessment_id');
    }

    public function textColor(): string
    {
        return RiskLevel::textColorFor($this->level_color);
    }
}
