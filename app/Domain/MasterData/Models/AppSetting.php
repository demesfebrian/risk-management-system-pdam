<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Models;

use App\Domain\Audit\Concerns\Auditable;
use App\Domain\MasterData\Policies\AppSettingPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $key
 * @property ?string $value
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
#[Fillable(['key', 'value'])]
#[UsePolicy(AppSettingPolicy::class)]
class AppSetting extends Model
{
    use Auditable;

    public static function valueOf(string $key): ?string
    {
        return static::query()->where('key', $key)->value('value');
    }

    public function auditLabel(): ?string
    {
        return $this->key;
    }
}
