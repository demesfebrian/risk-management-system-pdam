<?php

declare(strict_types=1);

namespace App\Http\Requests\MasterData;

use App\Domain\Incidents\Data\IncidentTypeData;
use App\Domain\Incidents\Models\IncidentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-LE-03: jenis kejadian; kode disimpan huruf besar agar unik tanpa memandang kapitalisasi.
class IncidentTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $type = $this->type();

        return $this->user()?->can($type !== null ? 'update' : 'create', $type ?? IncidentType::class) ?? false;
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
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9._-]+$/', Rule::unique('incident_types', 'code')->ignore($this->type()?->id)],
            'name' => ['required', 'string', 'max:255'],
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
            'code' => __('incidents.types.fields.code'),
            'name' => __('incidents.types.fields.name'),
            'description' => __('incidents.types.fields.description'),
        ];
    }

    public function toData(): IncidentTypeData
    {
        $description = trim($this->string('description')->toString());

        return new IncidentTypeData(
            code: $this->string('code')->toString(),
            name: trim($this->string('name')->toString()),
            description: $description !== '' ? $description : null,
            isActive: $this->boolean('is_active'),
        );
    }

    private function type(): ?IncidentType
    {
        $type = $this->route('incidentType');

        return $type instanceof IncidentType ? $type : null;
    }
}
