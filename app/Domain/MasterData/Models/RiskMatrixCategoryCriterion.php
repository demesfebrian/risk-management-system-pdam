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
 * @property string $category_code
 * @property int $impact
 * @property string $description
 */
#[Fillable(['category_code', 'impact', 'description'])]
#[WithoutTimestamps]
class RiskMatrixCategoryCriterion extends Model
{
    use Auditable;

    protected $table = 'risk_matrix_category_criteria';

    protected function casts(): array
    {
        return ['impact' => 'integer'];
    }

    /**
     * @return BelongsTo<RiskMatrix, $this>
     */
    public function matrix(): BelongsTo
    {
        return $this->belongsTo(RiskMatrix::class, 'risk_matrix_id');
    }
}
