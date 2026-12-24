<?php

declare(strict_types=1);

namespace App\Http\Requests\MasterData;

use App\Domain\MasterData\Models\RiskMatrix;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-MD-03, BR-01: skala dan rentang level harus menutup seluruh skor 1..maks tanpa celah atau tumpang tindih.
class UpdateRiskMatrixRequest extends FormRequest
{
    public const int MAX_LEVELS = 10;

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->matrix()) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $matrix = $this->matrix();

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('risk_matrices', 'name')->ignore($matrix->id)],
            'likelihood' => ['required', 'array', 'size:'.$matrix->likelihood_size],
            'likelihood.*.label' => ['required', 'string', 'max:100'],
            'likelihood.*.description' => ['nullable', 'string', 'max:2000'],
            'impact' => ['required', 'array', 'size:'.$matrix->impact_size],
            'impact.*.label' => ['required', 'string', 'max:100'],
            'impact.*.description' => ['nullable', 'string', 'max:2000'],
            'impact.*.financial_criteria' => ['nullable', 'string', 'max:2000'],
            'cells' => ['nullable', 'array', 'size:'.$matrix->likelihood_size],
            'cells.*' => ['required', 'array', 'size:'.$matrix->impact_size],
            'cells.*.*' => ['required', 'integer', 'min:1', 'max:999'],
            'levels' => [
                'required', 'array', 'min:1', 'max:'.self::MAX_LEVELS,
                function (string $attribute, mixed $value, Closure $fail) use ($matrix): void {
                    $maxScore = $this->filled('cells') ? $this->maxSubmittedScore() : $matrix->maxScore();
                    $ranges = collect((array) $value)
                        ->filter(fn ($level) => is_numeric($level['min_score'] ?? null) && is_numeric($level['max_score'] ?? null))
                        ->map(fn ($level) => ['min_score' => (int) $level['min_score'], 'max_score' => (int) $level['max_score']]);

                    if ($ranges->count() !== count((array) $value) || ! RiskMatrix::rangesCoverScores($ranges, $maxScore)) {
                        $fail(__('master-data.matrix.ranges_invalid', ['max' => $maxScore]));
                    }
                },
            ],
            'levels.*.name' => ['required', 'string', 'max:50', 'distinct'],
            'levels.*.min_score' => ['required', 'integer', 'min:1'],
            'levels.*.max_score' => ['required', 'integer', 'min:1'],
            'levels.*.color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('master-data.matrix.fields.name'),
            'likelihood.*.label' => __('master-data.matrix.fields.label'),
            'impact.*.label' => __('master-data.matrix.fields.label'),
            'levels.*.name' => __('master-data.matrix.fields.level_name'),
            'levels.*.min_score' => __('master-data.matrix.fields.min_score'),
            'levels.*.max_score' => __('master-data.matrix.fields.max_score'),
            'levels.*.color' => __('master-data.matrix.fields.color'),
        ];
    }

    /**
     * Skala dikirim sebagai list berurutan; nilai skala = posisi + 1.
     *
     * @return array<int, array{label: string, description: ?string}>
     */
    public function likelihood(): array
    {
        $scales = [];
        foreach (array_values((array) $this->validated('likelihood')) as $index => $row) {
            $scales[$index + 1] = ['label' => trim((string) $row['label']), 'description' => self::nullIfBlank($row['description'] ?? null)];
        }

        return $scales;
    }

    /**
     * @return array<int, array{label: string, description: ?string, financial_criteria: ?string}>
     */
    public function impact(): array
    {
        $scales = [];
        foreach (array_values((array) $this->validated('impact')) as $index => $row) {
            $scales[$index + 1] = [
                'label' => trim((string) $row['label']),
                'description' => self::nullIfBlank($row['description'] ?? null),
                'financial_criteria' => self::nullIfBlank($row['financial_criteria'] ?? null),
            ];
        }

        return $scales;
    }

    /**
     * @return list<array{name: string, min_score: int, max_score: int, color: string}>
     */
    public function levels(): array
    {
        return array_values(array_map(fn (array $level): array => [
            'name' => trim((string) $level['name']),
            'min_score' => (int) $level['min_score'],
            'max_score' => (int) $level['max_score'],
            'color' => mb_strtoupper((string) $level['color']),
        ], (array) $this->validated('levels')));
    }

    /**
     * Nilai sel dikirim sebagai baris kemungkinan 1..n berisi kolom dampak 1..n; null bila tidak diubah.
     *
     * @return array<int, array<int, int>>|null
     */
    public function cells(): ?array
    {
        if (! $this->filled('cells')) {
            return null;
        }

        $cells = [];
        foreach (array_values((array) $this->validated('cells')) as $row => $columns) {
            foreach (array_values((array) $columns) as $column => $score) {
                $cells[$row + 1][$column + 1] = (int) $score;
            }
        }

        return $cells;
    }

    private function maxSubmittedScore(): int
    {
        $scores = collect((array) $this->input('cells'))->flatten()->filter(fn ($score): bool => is_numeric($score));

        return $scores->isEmpty() ? 0 : (int) $scores->max();
    }

    public function matrix(): RiskMatrix
    {
        $matrix = $this->route('matrix');
        abort_unless($matrix instanceof RiskMatrix, 404);

        return $matrix;
    }

    private static function nullIfBlank(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? $value : null;
    }
}
