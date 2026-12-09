<?php

declare(strict_types=1);

namespace App\Http\Requests\Kri;

use App\Domain\Kri\Models\RiskKri;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

// FR-KRI-03: nilai pada periode yang sudah terisi ditimpa sebagai koreksi.
class KriValueRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $riskKri = $this->route('riskKri');

        return $user instanceof User && $riskKri instanceof RiskKri && $user->can('recordValue', $riskKri);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['value' => str_replace(',', '.', trim((string) $this->input('value')))]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'period_date' => ['required', 'date_format:Y-m-d'],
            'value' => ['required', 'numeric', 'between:-99999999999999,99999999999999'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'period_date' => __('kri.fields.period'),
            'value' => __('kri.fields.value'),
            'note' => __('kri.fields.note'),
        ];
    }

    public function periodDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', (string) $this->validated('period_date'))->startOfDay();
    }

    public function value(): string
    {
        return (string) $this->validated('value');
    }

    public function note(): ?string
    {
        $note = $this->validated('note');

        return filled($note) ? trim((string) $note) : null;
    }
}
