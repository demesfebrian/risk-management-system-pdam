<?php

declare(strict_types=1);

namespace App\Http\Requests\MasterData;

use App\Domain\Assessments\Enums\ControlType;
use App\Domain\MasterData\Models\ControlTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-MD-06: templat kontrol.
class ControlTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $template = $this->template();

        return $this->user()?->can($template !== null ? 'update' : 'create', $template ?? ControlTemplate::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['code' => mb_strtoupper(trim($this->string('code')->toString()))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9._-]+$/', Rule::unique('control_templates', 'code')->ignore($this->template()?->id)],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(ControlType::class)],
            'description' => ['nullable', 'string', 'max:1000'],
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
            'name' => __('master-data.library.fields.name'),
            'type' => __('master-data.library.fields.type'),
            'description' => __('master-data.library.fields.description'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForSave(): array
    {
        $description = trim($this->string('description')->toString());

        return [
            'code' => $this->string('code')->toString(),
            'name' => trim($this->string('name')->toString()),
            'type' => ControlType::from($this->string('type')->toString()),
            'description' => $description !== '' ? $description : null,
            'is_active' => $this->boolean('is_active'),
        ];
    }

    private function template(): ?ControlTemplate
    {
        $template = $this->route('controlTemplate');

        return $template instanceof ControlTemplate ? $template : null;
    }
}
