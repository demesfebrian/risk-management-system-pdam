<?php

declare(strict_types=1);

namespace App\Domain\Risks\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $risk_migration_batch_id
 * @property int $risk_id
 * @property int $old_category_id
 * @property int $new_category_id
 * @property ?int $old_process_area_id
 * @property ?int $new_process_area_id
 * @property ?int $reviewed_by
 * @property bool $flagged
 */
#[Fillable(['risk_id', 'old_category_id', 'new_category_id', 'old_process_area_id', 'new_process_area_id', 'reviewed_by', 'flagged'])]
class RiskMigrationItem extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['flagged' => 'boolean'];
    }
}
