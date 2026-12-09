<?php

declare(strict_types=1);

namespace App\Http\Requests\Risks;

use App\Domain\MasterData\Enums\PeriodStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-RR-05. Otorisasi oleh controller lewat RiskImportPolicy.
class RiskImportRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:'.config('rms.risk_import.max_kilobytes'), 'extensions:xlsx', 'mimes:xlsx'],
            'risk_period_id' => ['nullable', 'integer', Rule::exists('risk_periods', 'id')->where('status', PeriodStatus::Open->value)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => __('risks.import.errors.file_required'),
            'file.max' => __('risks.import.errors.file_too_large', ['max' => (int) config('rms.risk_import.max_kilobytes') / 1024]),
            'file.extensions' => __('risks.import.errors.file_type'),
            'file.mimes' => __('risks.import.errors.file_type'),
            'risk_period_id.exists' => __('risks.import.errors.period_invalid'),
        ];
    }
}
