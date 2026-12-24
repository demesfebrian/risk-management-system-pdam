<?php

declare(strict_types=1);

namespace App\Domain\Reports\Models;

use App\Domain\Attachments\Concerns\HasAttachments;
use App\Domain\Attachments\Contracts\Attachable;
use App\Domain\Audit\Concerns\Auditable;
use App\Domain\MasterData\Enums\PeriodType;
use App\Domain\Reports\Enums\TeamReportStatus;
use App\Domain\Reports\Policies\TeamReportPolicy;
use App\Domain\Reports\Support\TeamReportSchedule;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Laporan manajemen risiko Tim MR (Formulir D.9). Setelah terbit isinya dibekukan di kolom content.
 *
 * @property int $id
 * @property PeriodType $type
 * @property CarbonImmutable $start_date
 * @property CarbonImmutable $end_date
 * @property TeamReportStatus $status
 * @property ?string $decisions
 * @property ?array<int, string> $risk_decisions
 * @property ?string $program_achievements
 * @property ?string $maturity_result
 * @property ?string $recommendation_followup
 * @property ?string $appetite_proposal
 * @property ?array<string, mixed> $content
 * @property ?string $disk
 * @property ?string $pdf_path
 * @property ?string $xlsx_path
 * @property ?\Illuminate\Support\Carbon $published_at
 * @property ?int $published_by
 * @property int $created_by
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read ?User $publisher
 * @property-read User $creator
 * @property-read Collection<int, \App\Domain\Attachments\Models\Attachment> $attachments
 */
#[Fillable(['decisions', 'risk_decisions', 'program_achievements', 'maturity_result', 'recommendation_followup', 'appetite_proposal'])]
#[UsePolicy(TeamReportPolicy::class)]
class TeamReport extends Model implements Attachable
{
    use Auditable;
    use HasAttachments;

    public const array ANNUAL_FIELDS = ['program_achievements', 'maturity_result', 'recommendation_followup', 'appetite_proposal'];

    // File cetakan dibuat dari isi yang sudah dibekukan, sehingga lokasinya boleh dicatat setelah terbit.
    private const array FILE_COLUMNS = ['disk', 'pdf_path', 'xlsx_path', 'updated_at'];

    protected $attributes = [
        'status' => 'draft',
    ];

    protected function casts(): array
    {
        return [
            'type' => PeriodType::class,
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'status' => TeamReportStatus::class,
            'risk_decisions' => 'array',
            'content' => 'array',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $report): void {
            if ($report->getRawOriginal('status') === TeamReportStatus::Published->value && array_diff(array_keys($report->getDirty()), self::FILE_COLUMNS) !== []) {
                throw new LogicException('Laporan yang sudah diterbitkan tidak dapat diubah.');
            }
        });
        static::deleting(function (self $report): void {
            if ($report->isPublished()) {
                throw new LogicException('Laporan yang sudah diterbitkan tidak dapat dihapus.');
            }
        });
    }

    public function auditLabel(): ?string
    {
        return $this->title();
    }

    /**
     * @return list<string>
     */
    public function auditExcludedAttributes(): array
    {
        return ['content', 'disk', 'pdf_path', 'xlsx_path'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isPublished(): bool
    {
        return $this->status === TeamReportStatus::Published;
    }

    // Laporan bulan atau triwulan yang belum berakhir akan membekukan data yang belum lengkap.
    public function hasEnded(): bool
    {
        return CarbonImmutable::now((string) config('app.display_timezone'))->toDateString() > $this->end_date->toDateString();
    }

    public function periodLabel(): string
    {
        return $this->type->suggestedName($this->start_date);
    }

    public function title(): string
    {
        return __('team-reports.types.'.$this->type->value).' '.$this->periodLabel();
    }

    public function dueDate(): ?CarbonImmutable
    {
        return TeamReportSchedule::dueDate($this->type, $this->end_date);
    }

    /**
     * Isian yang wajib lengkap sebelum laporan diterbitkan.
     *
     * @return list<string>
     */
    public function missingFields(): array
    {
        $required = ['decisions', ...($this->type === PeriodType::Annual ? self::ANNUAL_FIELDS : [])];

        return array_values(array_filter($required, fn (string $field): bool => blank($this->getAttribute($field))));
    }
}
