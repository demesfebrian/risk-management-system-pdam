<?php

declare(strict_types=1);

namespace App\Http\Requests\MasterData;

use App\Domain\MasterData\Models\RiskMatrix;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-MD-03: matriks baru dibuat dari templat default dengan ukuran yang dipilih.
class CreateRiskMatrixRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', RiskMatrix::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $size = 'between:'.RiskMatrix::MIN_SIZE.','.RiskMatrix::MAX_SIZE;

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('risk_matrices', 'name')],
            'likelihood_size' => ['required', 'integer', $size],
            'impact_size' => ['required', 'integer', $size],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('master-data.matrix.fields.name'),
            'likelihood_size' => __('master-data.matrix.fields.likelihood_size'),
            'impact_size' => __('master-data.matrix.fields.impact_size'),
        ];
    }
}
