<?php

declare(strict_types=1);

namespace App\Http\Requests\Kri;

use App\Domain\Kri\Models\RiskKri;
use Illuminate\Foundation\Http\FormRequest;

// FR-KRI-03: impor nilai KRI dari template Excel.
class KriImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('importValues', RiskKri::class) ?? false;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:'.config('rms.kri_import.max_kilobytes'), 'extensions:xlsx', 'mimes:xlsx'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => __('kri.import.errors.file_required'),
            'file.max' => __('kri.import.errors.file_too_large', ['max' => (int) config('rms.kri_import.max_kilobytes') / 1024]),
            'file.extensions' => __('kri.import.errors.file_type'),
            'file.mimes' => __('kri.import.errors.file_type'),
        ];
    }
}
