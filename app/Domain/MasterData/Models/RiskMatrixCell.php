<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Models;

use App\Domain\Audit\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $risk_matrix_id
 * @property int $likelihood
 * @property int $impact
 * @property int $score
 */
#[Fillable(['likelihood', 'impact', 'score'])]
#[WithoutTimestamps]
class RiskMatrixCell extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return [
            'likelihood' => 'integer',
            'impact' => 'integer',
            'score' => 'integer',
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
