<?php

declare(strict_types=1);

namespace App\Domain\Reports\Models;

use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Enums\ReportFormat;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Policies\GeneratedReportPolicy;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Catatan pembuatan laporan, bukan data risiko, sehingga tidak dicatat di audit trail.
 *
 * @property int $id
 * @property int $user_id
 * @property ?int $schedule_id
 * @property ReportType $type
 * @property ReportFormat $format
 * @property array<string, int|string|null> $filters
 * @property ReportStatus $status
 * @property ?string $disk
 * @property ?string $path
 * @property ?string $file_name
 * @property ?int $size
 * @property ?string $error
 * @property ?\Illuminate\Support\Carbon $started_at
 * @property ?\Illuminate\Support\Carbon $finished_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read User $user
 */
#[Fillable(['user_id', 'schedule_id', 'type', 'format', 'filters', 'status', 'disk', 'path', 'file_name', 'size', 'error', 'started_at', 'finished_at'])]
#[UsePolicy(GeneratedReportPolicy::class)]
class GeneratedReport extends Model
{
    use Prunable;

    protected function casts(): array
    {
        return [
            'type' => ReportType::class,
            'format' => ReportFormat::class,
            'filters' => 'array',
            'status' => ReportStatus::class,
            'size' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reportFilters(): ReportFilters
    {
        return ReportFilters::fromArray($this->filters);
    }

    public function isDownloadable(): bool
    {
        return $this->status === ReportStatus::Completed && $this->disk !== null && $this->path !== null;
    }

    /**
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<', now()->subDays((int) config('rms.reports.retention_days')));
    }

    protected function pruning(): void
    {
        if ($this->disk !== null && $this->path !== null) {
            Storage::disk($this->disk)->delete($this->path);
        }
    }
}
