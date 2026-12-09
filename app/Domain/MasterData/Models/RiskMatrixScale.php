<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\MasterData\Enums\MatrixAxis;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $risk_matrix_id
 * @property MatrixAxis $axis
 * @property int $value
 * @property string $label
 * @property ?string $description
 * @property ?string $financial_criteria
 */
#[Fillable(['axis', 'value', 'label', 'description', 'financial_criteria'])]
#[WithoutTimestamps]
class RiskMatrixScale extends Model
{
    use Auditable;
    protected function casts(): array
    {
        return [
            'axis' => MatrixAxis::class,
            'value' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<RiskMatrix, $this>
     */
    public function matrix(): BelongsTo
    {
        return $this->belongsTo(RiskMatrix::class, 'risk_matrix_id');
    }
}
