<?php

declare(strict_types=1);

namespace App\Domain\Contexts\Models;

use App\Domain\Audit\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $risk_context_id
 * @property string $name
 * @property string $provision
 * @property int $position
 */
#[Fillable(['name', 'provision', 'position'])]
class RiskContextRegulation extends Model
{
    use Auditable;
}
