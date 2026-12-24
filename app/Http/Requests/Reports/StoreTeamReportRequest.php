<?php

declare(strict_types=1);

namespace App\Http\Requests\Reports;

use App\Domain\MasterData\Enums\PeriodType;
use App\Domain\Reports\Models\TeamReport;
use App\Domain\Reports\Support\TeamReportSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTeamReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', TeamReport::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $type = PeriodType::tryFrom($this->string('type')->toString());
        $today = CarbonImmutable::now((string) config('app.display_timezone'));
        $dates = $type === null ? [] : array_map(fn (CarbonImmutable $date): string => $date->toDateString(), TeamReportSchedule::startDates($type, $today));

        return [
            'type' => ['required', Rule::enum(PeriodType::class)],
            'start_date' => ['required', 'date_format:Y-m-d', Rule::in($dates), Rule::unique('team_reports', 'start_date')->where(fn (Builder $query) => $query->where('type', $type?->value))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['start_date.unique' => __('team-reports.errors.exists')];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['type' => __('team-reports.fields.type'), 'start_date' => __('team-reports.fields.period')];
    }

    public function type(): PeriodType
    {
        return PeriodType::from((string) $this->validated('type'));
    }

    public function startDate(): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $this->validated('start_date'));
    }
}
