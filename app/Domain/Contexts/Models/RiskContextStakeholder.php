<?php

declare(strict_types=1);

namespace App\Domain\Contexts\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\Contexts\Enums\StakeholderType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $risk_context_id
 * @property string $name
 * @property StakeholderType $type
 * @property string $relationship
 * @property int $position
 */
#[Fillable(['name', 'type', 'relationship', 'position'])]
class RiskContextStakeholder extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return ['type' => StakeholderType::class];
    }
}
