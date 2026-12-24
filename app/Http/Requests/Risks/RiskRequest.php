<?php

declare(strict_types=1);

namespace App\Http\Requests\Risks;

use App\Domain\Contexts\Support\ContextObjectives;
use App\Domain\Risks\Data\RiskData;
use App\Domain\Risks\Models\Risk;
use App\Domain\Risks\Models\RiskCause;
use App\Domain\Risks\Support\RiskFormOptions;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-RR-01, FR-RR-02. Dipakai untuk membuat dan mengubah risiko.
class RiskRequest extends FormRequest
{
    // Diperiksa sebelum validasi agar pengguna tanpa hak tidak menerima pesan validasi tentang pilihan yang sah.
    public function authorize(): bool
    {
        $risk = $this->risk();

        return $risk !== null ? $this->actor()->can('update', $risk) : $this->actor()->can('create', Risk::class);
    }

    protected function prepareForValidation(): void
    {
        // Baris kosong dibuang; bila semua kosong, satu baris disisakan agar pesan wajib isi tampil di sana.
        // Penanda C/UC ikut dibuang bersama penyebabnya agar urutannya tetap sejajar.
        $causes = [];
        $types = [];
        $rawTypes = (array) $this->input('cause_types', []);
        foreach ((array) $this->input('causes', []) as $index => $cause) {
            if (is_string($cause) && trim($cause) !== '') {
                $causes[] = trim($cause);
                $types[] = is_string($rawTypes[$index] ?? null) ? $rawTypes[$index] : '';
            }
        }

        $this->merge([
            'causes' => $causes ?: [''],
            'cause_types' => $types ?: [''],
            'impacts' => self::trimList($this->input('impacts')) ?: [''],
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $risk = $this->risk();
        $today = now(config('app.display_timezone'))->toDateString();
        $unitId = $this->integer('org_unit_id') ?: null;

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'org_unit_id' => ['required', 'integer', Rule::in(RiskFormOptions::unitIds($this->actor(), $risk))],
            'risk_category_id' => ['required', 'integer', Rule::in(RiskFormOptions::categoryIds($risk))],
            'process_area_id' => ['required', 'integer', Rule::in(RiskFormOptions::processAreaIds($risk))],
            'public_health' => ['boolean'],
            'risk_context_objective_id' => ['nullable', 'integer', Rule::in(ContextObjectives::ids($unitId, $risk))],
            'objective' => ['nullable', 'string', 'max:2000'],
            'sop_code' => ['nullable', 'string', 'max:50'],
            'sop_reference' => ['nullable', 'string', 'max:100'],
            'owner_id' => ['required', 'integer', Rule::in(RiskFormOptions::ownerIds($unitId))],
            'identified_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'causes' => ['required', 'array', 'min:1', 'max:'.Risk::MAX_FACTORS],
            'causes.*' => ['required', 'string', 'max:1000'],
            'cause_types' => ['required', 'array'],
            'cause_types.*' => ['required', Rule::in(RiskCause::CONTROLLABILITY)],
            'impacts' => ['required', 'array', 'min:1', 'max:'.Risk::MAX_FACTORS],
            'impacts.*' => ['required', 'string', 'max:1000'],
            'incident' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => __('risks.fields.title'),
            'description' => __('risks.fields.description'),
            'org_unit_id' => __('risks.fields.unit'),
            'risk_category_id' => __('risks.fields.category'),
            'process_area_id' => __('risks.fields.process_area'),
            'public_health' => __('risks.fields.public_health'),
            'cause_types' => __('risks.fields.cause_type'),
            'cause_types.*' => __('risks.fields.cause_type'),
            'risk_context_objective_id' => __('risks.fields.context_objective'),
            'objective' => __('risks.fields.objective'),
            'sop_code' => __('risks.fields.sop_code'),
            'sop_reference' => __('risks.fields.sop_reference'),
            'owner_id' => __('risks.fields.owner'),
            'identified_at' => __('risks.fields.identified_at'),
            'causes' => __('risks.fields.causes'),
            'causes.*' => __('risks.fields.cause'),
            'impacts' => __('risks.fields.impacts'),
            'impacts.*' => __('risks.fields.impact'),
        ];
    }

    public function toData(): RiskData
    {
        $validated = $this->validated();

        return new RiskData(
            title: trim($validated['title']),
            description: filled($validated['description'] ?? null) ? trim($validated['description']) : null,
            orgUnitId: (int) $validated['org_unit_id'],
            categoryId: (int) $validated['risk_category_id'],
            objective: filled($validated['objective'] ?? null) ? trim($validated['objective']) : null,
            ownerId: (int) $validated['owner_id'],
            identifiedAt: CarbonImmutable::createFromFormat('Y-m-d', $validated['identified_at'])->startOfDay(),
            causes: array_values($validated['causes']),
            impacts: array_values($validated['impacts']),
            sopCode: filled($validated['sop_code'] ?? null) ? trim($validated['sop_code']) : null,
            sopReference: filled($validated['sop_reference'] ?? null) ? trim($validated['sop_reference']) : null,
            processAreaId: (int) $validated['process_area_id'],
            publicHealth: $this->boolean('public_health'),
            causeTypes: array_values($validated['cause_types']),
            contextObjectiveId: filled($validated['risk_context_objective_id'] ?? null) ? (int) $validated['risk_context_objective_id'] : null,
        );
    }

    private function risk(): ?Risk
    {
        $risk = $this->route('risk');

        return $risk instanceof Risk ? $risk : null;
    }

    private function actor(): User
    {
        $user = $this->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    /**
     * @return list<string>
     */
    private static function trimList(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        return array_values(array_filter(
            array_map(fn ($item): string => is_string($item) ? trim($item) : '', $items),
            fn (string $item): bool => $item !== '',
        ));
    }
}
