<?php

declare(strict_types=1);

namespace App\Http\Requests\Contexts;

use App\Domain\Contexts\Data\RiskContextData;
use App\Domain\Contexts\Enums\ObjectiveSource;
use App\Domain\Contexts\Enums\StakeholderType;
use App\Domain\Contexts\Models\RiskContext;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Support\RiskFormOptions;
use App\Domain\Users\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-CTX-01. Unit dan periode hanya dipilih saat membuat.
class RiskContextRequest extends FormRequest
{
    private const array ROWS = ['objectives', 'stakeholders', 'regulations'];

    public function authorize(): bool
    {
        $context = $this->context();

        return $context !== null ? $this->actor()->can('update', $context) : $this->actor()->can('create', RiskContext::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $context = $this->context();
        $unitId = $context !== null ? $context->org_unit_id : ($this->integer('org_unit_id') ?: null);

        $rules = [
            'owner_id' => ['required', 'integer', Rule::in(RiskFormOptions::ownerIds($unitId))],
            'objectives.*.description' => ['required', 'string', 'max:1000'],
            'objectives.*.target' => ['required', 'string', 'max:100'],
            'objectives.*.measure_unit' => ['nullable', 'string', 'max:50'],
            'objectives.*.source' => ['required', Rule::enum(ObjectiveSource::class)],
            'stakeholders.*.name' => ['required', 'string', 'max:255'],
            'stakeholders.*.type' => ['required', Rule::enum(StakeholderType::class)],
            'stakeholders.*.relationship' => ['required', 'string', 'max:1000'],
            'regulations.*.name' => ['required', 'string', 'max:255'],
            'regulations.*.provision' => ['required', 'string', 'max:1000'],
        ];

        foreach (self::ROWS as $key) {
            $rules[$key] = ['required', 'array', 'list', 'min:1', 'max:'.RiskContext::MAX_ROWS];
            $rules[$key.'.*.id'] = ['nullable', 'integer'];
        }

        if ($context === null) {
            $rules['org_unit_id'] = ['required', 'integer', Rule::in(RiskFormOptions::unitIds($this->actor()))];
            $rules['risk_period_id'] = ['required', 'integer', Rule::in(RiskPeriod::query()->open()->pluck('id')->all())];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'org_unit_id' => __('contexts.fields.unit'),
            'risk_period_id' => __('contexts.fields.period'),
            'owner_id' => __('contexts.fields.owner'),
            'objectives' => __('contexts.fields.objectives'),
            'objectives.*.description' => __('contexts.fields.objective'),
            'objectives.*.target' => __('contexts.fields.target'),
            'objectives.*.measure_unit' => __('contexts.fields.measure_unit'),
            'objectives.*.source' => __('contexts.fields.source'),
            'stakeholders' => __('contexts.fields.stakeholders'),
            'stakeholders.*.name' => __('contexts.fields.stakeholder'),
            'stakeholders.*.type' => __('contexts.fields.stakeholder_type'),
            'stakeholders.*.relationship' => __('contexts.fields.relationship'),
            'regulations' => __('contexts.fields.regulations'),
            'regulations.*.name' => __('contexts.fields.regulation'),
            'regulations.*.provision' => __('contexts.fields.provision'),
        ];
    }

    public function toData(): RiskContextData
    {
        $validated = $this->validated();
        $id = fn (array $row): ?int => filled($row['id'] ?? null) ? (int) $row['id'] : null;

        return new RiskContextData(
            ownerId: (int) $validated['owner_id'],
            objectives: array_values(array_map(fn (array $row): array => [
                'id' => $id($row),
                'description' => trim($row['description']),
                'target' => trim($row['target']),
                'measure_unit' => filled($row['measure_unit'] ?? null) ? trim($row['measure_unit']) : null,
                'source' => (string) $row['source'],
            ], $validated['objectives'])),
            stakeholders: array_values(array_map(fn (array $row): array => [
                'id' => $id($row),
                'name' => trim($row['name']),
                'type' => (string) $row['type'],
                'relationship' => trim($row['relationship']),
            ], $validated['stakeholders'])),
            regulations: array_values(array_map(fn (array $row): array => [
                'id' => $id($row),
                'name' => trim($row['name']),
                'provision' => trim($row['provision']),
            ], $validated['regulations'])),
        );
    }

    public function unit(): OrgUnit
    {
        return OrgUnit::findOrFail((int) $this->validated('org_unit_id'));
    }

    public function period(): RiskPeriod
    {
        return RiskPeriod::findOrFail((int) $this->validated('risk_period_id'));
    }

    private function context(): ?RiskContext
    {
        $context = $this->route('context');

        return $context instanceof RiskContext ? $context : null;
    }

    private function actor(): User
    {
        $user = $this->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
