<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\MasterData\Support\ColorContrast;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $risk_matrix_id
 * @property string $name
 * @property int $min_score
 * @property int $max_score
 * @property string $color
 */
#[Fillable(['name', 'min_score', 'max_score', 'color'])]
#[WithoutTimestamps]
class RiskLevel extends Model
{
    use Auditable;
    protected function casts(): array
    {
        return [
            'min_score' => 'integer',
            'max_score' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<RiskMatrix, $this>
     */
    public function matrix(): BelongsTo
    {
        return $this->belongsTo(RiskMatrix::class, 'risk_matrix_id');
    }

    // Warna latar dapat diatur bebas, jadi warna teks dipilih otomatis agar kontras tetap terbaca.
    public function textColor(): string
    {
        return self::textColorFor($this->color);
    }

    public static function textColorFor(string $color): string
    {
        return ColorContrast::foregroundFor($color);
    }
}
