<?php

declare(strict_types=1);

namespace App\Http\Requests\Reports;

use App\Domain\MasterData\Enums\PeriodType;
use App\Domain\Reports\Actions\BuildDashboardAction;
use App\Domain\Reports\Models\TeamReport;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTeamReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('edit', $this->report()) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = ['decisions' => ['nullable', 'string', $this->report()->type === PeriodType::Monthly ? 'max:1000' : 'max:5000']];

        if ($this->report()->type !== PeriodType::Monthly) {
            $rules['risk_decisions'] = ['nullable', 'array', 'max:'.BuildDashboardAction::TOP_RISKS];
            $rules['risk_decisions.*.risk_id'] = ['required', 'integer', 'exists:risks,id'];
            $rules['risk_decisions.*.text'] = ['nullable', 'string', 'max:500'];
        }

        foreach ($this->report()->type === PeriodType::Annual ? TeamReport::ANNUAL_FIELDS : [] as $field) {
            $rules[$field] = ['nullable', 'string', 'max:5000'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = ['risk_decisions.*.text' => __('team-reports.fields.decisions')];
        foreach (['decisions', ...TeamReport::ANNUAL_FIELDS] as $field) {
            $attributes[$field] = __('team-reports.fields.'.$field);
        }

        return $attributes;
    }

    /**
     * @return array<string, mixed>
     */
    public function narrative(): array
    {
        $data = $this->validated();

        if (array_key_exists('risk_decisions', $data)) {
            $decisions = [];
            foreach ($data['risk_decisions'] ?? [] as $row) {
                if (filled($row['text'] ?? null)) {
                    $decisions[(int) $row['risk_id']] = trim((string) $row['text']);
                }
            }
            $data['risk_decisions'] = $decisions;
        }

        return $data;
    }

    private function report(): TeamReport
    {
        $report = $this->route('teamReport');
        abort_unless($report instanceof TeamReport, 404);

        return $report;
    }
}
