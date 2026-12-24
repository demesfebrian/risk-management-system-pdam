<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Models;

use App\Domain\Assessments\Enums\ControlDesign;
use App\Domain\Assessments\Enums\ControlEffectiveness;
use App\Domain\Assessments\Enums\ControlType;
use App\Domain\Audit\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $risk_assessment_id
 * @property string $name
 * @property ControlType $type
 * @property ?ControlDesign $design
 * @property ControlEffectiveness $effectiveness
 * @property ?string $description
 * @property int $position
 */
#[Fillable(['name', 'type', 'design', 'effectiveness', 'description', 'position'])]
class RiskControl extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return [
            'type' => ControlType::class,
            'design' => ControlDesign::class,
            'effectiveness' => ControlEffectiveness::class,
        ];
    }

    /**
     * @return BelongsTo<RiskAssessment, $this>
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(RiskAssessment::class, 'risk_assessment_id');
    }
}
