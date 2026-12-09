<?php

declare(strict_types=1);

namespace App\Http\Requests\MasterData;

use App\Domain\MasterData\Models\RiskTemplate;
use App\Domain\Risks\Models\Risk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-MD-06: templat risiko; kode disimpan huruf besar agar unik tanpa memandang kapitalisasi.
class RiskTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $template = $this->template();

        return $this->user()?->can($template !== null ? 'update' : 'create', $template ?? RiskTemplate::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => mb_strtoupper(trim($this->string('code')->toString())),
            'causes' => self::trimList($this->input('causes')),
            'impacts' => self::trimList($this->input('impacts')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9._-]+$/', Rule::unique('risk_templates', 'code')->ignore($this->template()?->id)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'risk_category_id' => ['nullable', 'integer', 'exists:risk_categories,id'],
            'causes' => ['required', 'array', 'min:1', 'max:'.Risk::MAX_FACTORS],
            'causes.*' => ['required', 'string', 'max:1000'],
            'impacts' => ['required', 'array', 'min:1', 'max:'.Risk::MAX_FACTORS],
            'impacts.*' => ['required', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => __('master-data.library.fields.code'),
            'title' => __('master-data.library.fields.title'),
            'description' => __('master-data.library.fields.description'),
            'risk_category_id' => __('master-data.library.fields.category'),
            'causes' => __('risks.fields.causes'),
            'causes.*' => __('risks.fields.cause'),
            'impacts' => __('risks.fields.impacts'),
            'impacts.*' => __('risks.fields.impact'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForSave(): array
    {
        $description = trim($this->string('description')->toString());
        $category = $this->input('risk_category_id');

        return [
            'code' => $this->string('code')->toString(),
            'title' => trim($this->string('title')->toString()),
            'description' => $description !== '' ? $description : null,
            'risk_category_id' => filled($category) ? (int) $category : null,
            'causes' => array_values($this->validated('causes')),
            'impacts' => array_values($this->validated('impacts')),
            'is_active' => $this->boolean('is_active'),
        ];
    }

    /**
     * @return list<string>
     */
    private static function trimList(mixed $items): array
    {
        return is_array($items)
            ? array_values(array_filter(array_map(fn (mixed $item): string => is_string($item) ? trim($item) : '', $items), fn (string $item): bool => $item !== ''))
            : [];
    }

    private function template(): ?RiskTemplate
    {
        $template = $this->route('riskTemplate');

        return $template instanceof RiskTemplate ? $template : null;
    }
}
