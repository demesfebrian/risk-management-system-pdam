<?php

declare(strict_types=1);

namespace App\Http\Requests\MasterData;

use App\Domain\Kri\Data\KriData;
use App\Domain\Kri\Enums\KriDirection;
use App\Domain\Kri\Enums\KriFrequency;
use App\Domain\Kri\Models\Kri;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-KRI-01: definisi KRI di pustaka.
class KriRequest extends FormRequest
{
    public function authorize(): bool
    {
        $kri = $this->kri();

        return $this->user()?->can($kri !== null ? 'update' : 'create', $kri ?? Kri::class) ?? false;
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
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9._-]+$/', Rule::unique('kris', 'code')->ignore($this->kri()?->id)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'unit' => ['required', 'string', 'max:30'],
            'frequency' => ['required', Rule::enum(KriFrequency::class)],
            'direction' => ['required', Rule::enum(KriDirection::class)],
            'source' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => __('kri.fields.code'),
            'name' => __('kri.fields.name'),
            'description' => __('kri.fields.description'),
            'unit' => __('kri.fields.unit'),
            'frequency' => __('kri.fields.frequency'),
            'direction' => __('kri.fields.direction'),
            'source' => __('kri.fields.source'),
        ];
    }

    public function toData(): KriData
    {
        $optional = function (string $key): ?string {
            $value = trim($this->string($key)->toString());

            return $value !== '' ? $value : null;
        };

        return new KriData(
            code: $this->string('code')->toString(),
            name: trim($this->string('name')->toString()),
            description: $optional('description'),
            unit: trim($this->string('unit')->toString()),
            frequency: KriFrequency::from($this->string('frequency')->toString()),
            direction: KriDirection::from($this->string('direction')->toString()),
            source: $optional('source'),
            isActive: $this->boolean('is_active'),
        );
    }

    private function kri(): ?Kri
    {
        $kri = $this->route('kri');

        return $kri instanceof Kri ? $kri : null;
    }
}
