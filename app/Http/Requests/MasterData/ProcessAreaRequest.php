<?php

declare(strict_types=1);

namespace App\Http\Requests\MasterData;

use App\Domain\MasterData\Data\ProcessAreaData;
use App\Domain\MasterData\Models\ProcessArea;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Area Proses (Buku Pedoman v8, Tabel 65): dimensi risiko yang terpisah dari kategori.
class ProcessAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $area = $this->area();

        return $this->user()?->can($area !== null ? 'update' : 'create', $area ?? ProcessArea::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150', Rule::unique('process_areas', 'name')->ignore($this->area()?->id)],
            'scope' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('master-data.process_areas.fields.name'),
            'scope' => __('master-data.process_areas.fields.scope'),
        ];
    }

    public function toData(): ProcessAreaData
    {
        $scope = trim($this->string('scope')->toString());

        return new ProcessAreaData(
            name: trim($this->string('name')->toString()),
            scope: $scope !== '' ? $scope : null,
            isActive: $this->boolean('is_active'),
        );
    }

    private function area(): ?ProcessArea
    {
        $area = $this->route('processArea');

        return $area instanceof ProcessArea ? $area : null;
    }
}
