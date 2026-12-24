<?php

declare(strict_types=1);

namespace App\Http\Requests\MasterData;

use App\Domain\MasterData\Data\RiskCategoryData;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskMatrix;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-MD-02, FR-MD-04: kategori maksimal dua level; appetite dan toleransi hanya pada kategori induk.
class RiskCategoryRequest extends FormRequest
{
    public const int FALLBACK_MAX_SCORE = 999;

    public function authorize(): bool
    {
        $category = $this->category();

        return $this->user()?->can($category !== null ? 'update' : 'create', $category ?? RiskCategory::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['code' => mb_strtoupper(trim($this->string('code')->toString()))]);
    }

    // Appetite dibandingkan dengan skor residual, jadi tidak boleh melebihi skor tertinggi matriks aktif.
    public static function maxScore(): int
    {
        return RiskMatrix::active()?->maxScore() ?? self::FALLBACK_MAX_SCORE;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $category = $this->category();
        $isTopLevel = ! $this->filled('parent_id');
        $maxScore = self::maxScore();

        return [
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9._-]+$/', Rule::unique('risk_categories', 'code')->ignore($category?->id)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'parent_id' => [
                'nullable', 'integer',
                Rule::exists('risk_categories', 'id')->whereNull('parent_id'),
                Rule::notIn(array_filter([$category?->id])),
                // Kategori yang sudah punya sub-kategori tidak bisa menjadi sub-kategori (maks. 2 level).
                Rule::prohibitedIf(fn (): bool => $category !== null && RiskCategory::where('parent_id', $category->id)->exists()),
            ],
            'appetite' => $isTopLevel ? ['nullable', 'integer', 'min:1', 'max:'.$maxScore] : ['nullable'],
            'tolerance_description' => $isTopLevel ? ['nullable', 'string', 'max:1000'] : ['nullable'],
            'allows_acceptance' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'parent_id.exists' => __('master-data.categories.parent_not_top_level'),
            'parent_id.not_in' => __('master-data.categories.parent_not_top_level'),
            'parent_id.prohibited' => __('master-data.categories.has_children'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => __('master-data.categories.fields.code'),
            'name' => __('master-data.categories.fields.name'),
            'description' => __('master-data.categories.fields.description'),
            'parent_id' => __('master-data.categories.fields.parent'),
            'appetite' => __('master-data.categories.fields.appetite'),
            'tolerance_description' => __('master-data.categories.fields.tolerance'),
        ];
    }

    public function toData(): RiskCategoryData
    {
        $isTopLevel = ! $this->filled('parent_id');
        $description = trim($this->string('description')->toString());
        $tolerance = trim($this->string('tolerance_description')->toString());

        return new RiskCategoryData(
            code: $this->string('code')->toString(),
            name: trim($this->string('name')->toString()),
            description: $description !== '' ? $description : null,
            parentId: $isTopLevel ? null : $this->integer('parent_id'),
            appetite: $isTopLevel && $this->filled('appetite') ? $this->integer('appetite') : null,
            toleranceDescription: $isTopLevel && $tolerance !== '' ? $tolerance : null,
            isActive: $this->boolean('is_active'),
            allowsAcceptance: ! $this->has('allows_acceptance') || $this->boolean('allows_acceptance'),
        );
    }

    private function category(): ?RiskCategory
    {
        $category = $this->route('category');

        return $category instanceof RiskCategory ? $category : null;
    }
}
