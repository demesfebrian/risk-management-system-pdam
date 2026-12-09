<?php

declare(strict_types=1);

namespace App\Http\Requests\MasterData;

use App\Domain\MasterData\Enums\OrgUnitLevel;
use App\Domain\MasterData\Models\OrgUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-MD-01: unit induk tidak boleh unit itu sendiri atau turunannya agar struktur tetap berbentuk pohon.
class OrgUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        $unit = $this->unit();

        return $this->user()?->can($unit !== null ? 'update' : 'create', $unit ?? OrgUnit::class) ?? false;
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
        $unit = $this->unit();

        return [
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9._-]+$/', Rule::unique('org_units', 'code')->ignore($unit?->id)],
            'name' => ['required', 'string', 'max:255'],
            'level' => ['required', Rule::enum(OrgUnitLevel::class)],
            'parent_id' => ['nullable', 'integer', Rule::exists('org_units', 'id'), Rule::notIn($unit === null ? [] : [$unit->id, ...$unit->descendantIds()])],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['parent_id.not_in' => __('master-data.org_units.parent_cycle')];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => __('master-data.org_units.fields.code'),
            'name' => __('master-data.org_units.fields.name'),
            'level' => __('master-data.org_units.fields.level'),
            'parent_id' => __('master-data.org_units.fields.parent'),
        ];
    }

    public function level(): OrgUnitLevel
    {
        return OrgUnitLevel::from($this->string('level')->toString());
    }

    public function parentId(): ?int
    {
        return $this->filled('parent_id') ? $this->integer('parent_id') : null;
    }

    private function unit(): ?OrgUnit
    {
        $unit = $this->route('orgUnit');

        return $unit instanceof OrgUnit ? $unit : null;
    }
}
