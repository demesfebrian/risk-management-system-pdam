<?php

declare(strict_types=1);

namespace App\Http\Requests\Treatments;

use App\Domain\Treatments\Models\RiskTreatment;
use Illuminate\Foundation\Http\FormRequest;

// FR-RT-08.
class AcceptanceOpinionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $treatment = $this->route('treatment');

        return $treatment instanceof RiskTreatment && ($this->user()?->can('giveOpinion', $treatment) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['opinion' => ['required', 'string', 'max:5000']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['opinion' => __('treatments.opinion.field')];
    }
}
