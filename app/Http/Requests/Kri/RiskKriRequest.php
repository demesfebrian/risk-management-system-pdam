<?php

declare(strict_types=1);

namespace App\Http\Requests\Kri;

use App\Domain\Kri\Enums\KriDirection;
use App\Domain\Kri\Models\Kri;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Kri\Support\AvailableKris;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-KRI-01, FR-KRI-02: memasang KRI ke risiko beserta ambang batasnya.
class RiskKriRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        abort_unless($user instanceof User, 403);

        $riskKri = $this->riskKri();

        return $riskKri !== null ? $user->can('update', $riskKri) : $user->can('create', [RiskKri::class, $this->risk()]);
    }

    protected function prepareForValidation(): void
    {
        // Koma desimal gaya Indonesia diterima.
        $this->merge([
            'yellow_threshold' => str_replace(',', '.', trim((string) $this->input('yellow_threshold'))),
            'red_threshold' => str_replace(',', '.', trim((string) $this->input('red_threshold'))),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'yellow_threshold' => ['nullable', 'required_with:red_threshold', 'numeric', 'between:-99999999999999,99999999999999'],
            'red_threshold' => ['nullable', 'required_with:yellow_threshold', 'numeric', 'between:-99999999999999,99999999999999', $this->worseThanYellow()],
            'responsible_id' => ['nullable', 'integer', Rule::in(RiskTreatment::picCandidatesFor($this->risk())->pluck('id')->all())],
        ];

        if ($this->riskKri() === null) {
            $rules['kri_id'] = ['required', 'integer', Rule::in(AvailableKris::for($this->risk())->pluck('id')->all())];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'yellow_threshold.required_with' => __('kri.errors.thresholds_pair'),
            'red_threshold.required_with' => __('kri.errors.thresholds_pair'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kri_id' => __('kri.fields.kri'),
            'yellow_threshold' => __('kri.fields.yellow_threshold'),
            'red_threshold' => __('kri.fields.red_threshold'),
            'responsible_id' => __('kri.fields.responsible'),
        ];
    }

    public function yellow(): ?string
    {
        return filled($this->validated('yellow_threshold')) ? (string) $this->validated('yellow_threshold') : null;
    }

    public function red(): ?string
    {
        return filled($this->validated('red_threshold')) ? (string) $this->validated('red_threshold') : null;
    }

    public function responsibleId(): ?int
    {
        return filled($this->validated('responsible_id')) ? (int) $this->validated('responsible_id') : null;
    }

    public function selectedKri(): ?Kri
    {
        $riskKri = $this->riskKri();
        if ($riskKri !== null) {
            return $riskKri->kri;
        }

        $id = $this->input('kri_id');

        return is_numeric($id) ? Kri::find((int) $id) : null;
    }

    public function risk(): Risk
    {
        $riskKri = $this->riskKri();
        if ($riskKri !== null) {
            return $riskKri->risk;
        }

        $risk = $this->route('risk');
        abort_unless($risk instanceof Risk, 404);

        return $risk;
    }

    // FR-KRI-02: batas Merah harus berada di sisi yang lebih buruk dari batas Kuning sesuai arah KRI.
    private function worseThanYellow(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $kri = $this->selectedKri();
            $yellow = $this->input('yellow_threshold');

            if ($kri === null || ! is_numeric($value) || ! is_numeric($yellow)) {
                return;
            }

            $valid = $kri->direction === KriDirection::HigherWorse
                ? (float) $value > (float) $yellow
                : (float) $value < (float) $yellow;

            if (! $valid) {
                $fail(__('kri.errors.threshold_order.'.$kri->direction->value));
            }
        };
    }

    private function riskKri(): ?RiskKri
    {
        $riskKri = $this->route('riskKri');

        return $riskKri instanceof RiskKri ? $riskKri : null;
    }
}
