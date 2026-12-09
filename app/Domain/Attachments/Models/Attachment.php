<?php

declare(strict_types=1);

namespace App\Domain\Attachments\Models;

use App\Domain\Attachments\Policies\AttachmentPolicy;
use App\Domain\Audit\Concerns\Auditable;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Number;

/**
 * @property int $id
 * @property string $attachable_type
 * @property int $attachable_id
 * @property string $original_name
 * @property string $disk
 * @property string $path
 * @property string $mime_type
 * @property int $size
 * @property string $sha256
 * @property int $uploaded_by
 * @property \Illuminate\Support\Carbon $created_at
 * @property-read Model $attachable
 * @property-read User $uploader
 */
#[Fillable(['original_name', 'disk', 'path', 'mime_type', 'size', 'sha256', 'uploaded_by'])]
#[UsePolicy(AttachmentPolicy::class)]
class Attachment extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    public function auditLabel(): ?string
    {
        return $this->original_name;
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function humanSize(): string
    {
        return Number::fileSize($this->size, precision: 1);
    }
}
