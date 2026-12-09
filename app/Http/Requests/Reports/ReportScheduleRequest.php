<?php

declare(strict_types=1);

namespace App\Http\Requests\Reports;

use App\Domain\Reports\Enums\ReportFormat;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Enums\ScheduleFrequency;
use App\Domain\Reports\Models\ReportSchedule;
use App\Domain\Reports\Support\ReportOptions;
use App\Domain\Users\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// FR-RP-07: jadwal pengiriman laporan; periode dan rentang tanggal ditentukan saat laporan dibuat.
class ReportScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $schedule = $this->schedule();

        return $this->user()?->can($schedule !== null ? 'update' : 'create', $schedule ?? ReportSchedule::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $frequency = ScheduleFrequency::tryFrom($this->string('frequency')->toString());

        return [
            'type' => ['required', Rule::enum(ReportType::class)],
            'format' => ['required', Rule::enum(ReportFormat::class)],
            'frequency' => ['required', Rule::enum(ScheduleFrequency::class)],
            'day' => ['required', 'integer', 'min:1', 'max:'.($frequency?->maxDay() ?? 28)],
            'unit' => ['nullable', Rule::in(array_map(fn (array $row): string => (string) $row['unit']->id, ReportOptions::units($this->actor())))],
            'category' => ['nullable', Rule::exists('risk_categories', 'id')->whereNull('parent_id')],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => __('reports.fields.type'),
            'format' => __('reports.fields.format'),
            'frequency' => __('reports.schedules.fields.frequency'),
            'day' => __('reports.schedules.fields.day'),
            'unit' => __('reports.fields.unit'),
            'category' => __('reports.fields.category'),
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $max = (int) config('rms.reports.max_schedules');

            if ($this->schedule() === null && ReportSchedule::query()->where('user_id', $this->actor()->id)->count() >= $max) {
                $validator->errors()->add('type', __('reports.schedules.errors.limit', ['max' => $max]));
            }
        }];
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForSave(): array
    {
        $unit = $this->string('unit')->toString();
        $category = $this->string('category')->toString();

        return [
            'user_id' => $this->actor()->id,
            'type' => ReportType::from($this->string('type')->toString()),
            'format' => ReportFormat::from($this->string('format')->toString()),
            'frequency' => ScheduleFrequency::from($this->string('frequency')->toString()),
            'day' => $this->integer('day'),
            'unit_id' => $unit !== '' ? (int) $unit : null,
            'category_id' => $category !== '' ? (int) $category : null,
            'is_active' => $this->boolean('is_active'),
        ];
    }

    public function actor(): User
    {
        $user = $this->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function schedule(): ?ReportSchedule
    {
        $schedule = $this->route('schedule');

        return $schedule instanceof ReportSchedule ? $schedule : null;
    }
}
