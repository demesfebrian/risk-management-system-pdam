<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Models;

use App\Domain\Assessments\Enums\ControlType;
use App\Domain\Audit\Concerns\Auditable;
use App\Domain\MasterData\Policies\LibraryTemplatePolicy;
use Database\Factories\ControlTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property ControlType $type
 * @property ?string $description
 * @property bool $is_active
 */
#[Fillable(['code', 'name', 'type', 'description', 'is_active'])]
#[UseFactory(ControlTemplateFactory::class)]
#[UsePolicy(LibraryTemplatePolicy::class)]
class ControlTemplate extends Model
{
    use Auditable;

    /** @use HasFactory<ControlTemplateFactory> */
    use HasFactory;

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['type' => ControlType::class, 'is_active' => 'boolean'];
    }

    public function auditLabel(): ?string
    {
        return $this->code.' '.$this->name;
    }
}
