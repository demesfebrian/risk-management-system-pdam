<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\MasterData\Policies\LibraryTemplatePolicy;
use Database\Factories\RiskTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $code
 * @property string $title
 * @property ?string $description
 * @property ?int $risk_category_id
 * @property list<string> $causes
 * @property list<string> $impacts
 * @property bool $is_active
 * @property-read ?RiskCategory $category
 */
#[Fillable(['code', 'title', 'description', 'risk_category_id', 'causes', 'impacts', 'is_active'])]
#[UseFactory(RiskTemplateFactory::class)]
#[UsePolicy(LibraryTemplatePolicy::class)]
class RiskTemplate extends Model
{
    use Auditable;

    /** @use HasFactory<RiskTemplateFactory> */
    use HasFactory;

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['causes' => 'array', 'impacts' => 'array', 'is_active' => 'boolean'];
    }

    public function auditLabel(): ?string
    {
        return $this->code.' '.$this->title;
    }

    /**
     * @return BelongsTo<RiskCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(RiskCategory::class, 'risk_category_id');
    }
}
