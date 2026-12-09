<?php

declare(strict_types=1);

namespace App\Http\Requests\MasterData;

use App\Domain\MasterData\Data\RiskPeriodData;
use App\Domain\MasterData\Enums\PeriodType;
use App\Domain\MasterData\Models\RiskPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-MD-07: periode penilaian bulanan, kuartalan, atau tahunan.
class RiskPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        $period = $this->period();

        return $this->user()?->can($period !== null ? 'update' : 'create', $period ?? RiskPeriod::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('risk_periods', 'name')->ignore($this->period()?->id)],
            'type' => ['required', Rule::enum(PeriodType::class)],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('master-data.periods.fields.name'),
            'type' => __('master-data.periods.fields.type'),
            'start_date' => __('master-data.periods.fields.start_date'),
            'end_date' => __('master-data.periods.fields.end_date'),
        ];
    }

    public function toData(): RiskPeriodData
    {
        return new RiskPeriodData(
            name: trim($this->string('name')->toString()),
            type: PeriodType::from($this->string('type')->toString()),
            startDate: CarbonImmutable::createFromFormat('Y-m-d', $this->string('start_date')->toString())->startOfDay(),
            endDate: CarbonImmutable::createFromFormat('Y-m-d', $this->string('end_date')->toString())->startOfDay(),
        );
    }

    private function period(): ?RiskPeriod
    {
        $period = $this->route('period');

        return $period instanceof RiskPeriod ? $period : null;
    }
}
