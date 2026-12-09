<?php

declare(strict_types=1);

namespace App\Http\Requests\Incidents;

use App\Domain\Incidents\Data\IncidentData;
use App\Domain\Incidents\Models\Incident;
use App\Domain\Incidents\Support\IncidentFormOptions;
use App\Domain\Incidents\Support\Rupiah;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// FR-LE-01, FR-LE-02, FR-LE-04.
class IncidentRequest extends FormRequest
{
    private const array AMOUNTS = ['potential_loss', 'actual_loss', 'recovery_amount'];

    public function authorize(): bool
    {
        $incident = $this->incident();

        return $incident !== null ? $this->actor()->can('update', $incident) : $this->actor()->can('create', Incident::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $incident = $this->incident();
        $unit = $this->unit();
        $today = Incident::today()->toDateString();

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'cause' => ['required', 'string', 'max:2000'],
            'org_unit_id' => ['required', 'integer', Rule::in(IncidentFormOptions::unitIds($this->actor(), $incident))],
            'incident_type_id' => ['required', 'integer', Rule::in(IncidentFormOptions::types($incident)->pluck('id')->all())],
            'risk_category_id' => ['required', 'integer', Rule::in(IncidentFormOptions::categoryIds($incident))],
            'risk_id' => ['nullable', 'integer', Rule::in($unit !== null ? Incident::linkableRisksFor($unit->id)->pluck('id')->all() : [])],
            'occurred_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'discovered_at' => ['required', 'date_format:Y-m-d', 'after_or_equal:occurred_at', 'before_or_equal:'.$today],
            'potential_loss' => ['nullable', 'string', 'max:30'],
            'actual_loss' => ['nullable', 'string', 'max:30'],
            'recovery_amount' => ['nullable', 'string', 'max:30'],
            'verifier_id' => ['required', 'integer', Rule::in($unit !== null ? Incident::verifierCandidatesFor($unit, $this->reporter())->pluck('id')->all() : [])],
        ];
    }

    /**
     * Nominal ditulis gaya Indonesia (titik ribuan, koma desimal) sehingga diperiksa dengan parser Rupiah.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $amounts = [];
            foreach (self::AMOUNTS as $field) {
                $amounts[$field] = Rupiah::parse((string) $this->input($field));
                if ($amounts[$field] === null) {
                    $validator->errors()->add($field, __('incidents.errors.amount'));
                }
            }

            if ($amounts['actual_loss'] !== null && $amounts['recovery_amount'] !== null
                && IncidentData::cents($amounts['recovery_amount']) > IncidentData::cents($amounts['actual_loss'])) {
                $validator->errors()->add('recovery_amount', __('incidents.errors.recovery_exceeds_actual'));
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => __('incidents.fields.title'),
            'description' => __('incidents.fields.description'),
            'cause' => __('incidents.fields.cause'),
            'org_unit_id' => __('incidents.fields.unit'),
            'incident_type_id' => __('incidents.fields.type'),
            'risk_category_id' => __('incidents.fields.category'),
            'risk_id' => __('incidents.fields.risk'),
            'occurred_at' => __('incidents.fields.occurred_at'),
            'discovered_at' => __('incidents.fields.discovered_at'),
            'verifier_id' => __('incidents.fields.verifier'),
        ];
    }

    public function toData(): IncidentData
    {
        $validated = $this->validated();

        return new IncidentData(
            title: trim($validated['title']),
            description: trim($validated['description']),
            cause: trim($validated['cause']),
            orgUnitId: (int) $validated['org_unit_id'],
            typeId: (int) $validated['incident_type_id'],
            categoryId: (int) $validated['risk_category_id'],
            riskId: filled($validated['risk_id'] ?? null) ? (int) $validated['risk_id'] : null,
            occurredAt: CarbonImmutable::createFromFormat('Y-m-d', $validated['occurred_at'])->startOfDay(),
            discoveredAt: CarbonImmutable::createFromFormat('Y-m-d', $validated['discovered_at'])->startOfDay(),
            potentialLoss: (string) Rupiah::parse((string) ($validated['potential_loss'] ?? '')),
            actualLoss: (string) Rupiah::parse((string) ($validated['actual_loss'] ?? '')),
            recoveryAmount: (string) Rupiah::parse((string) ($validated['recovery_amount'] ?? '')),
            verifierId: (int) $validated['verifier_id'],
        );
    }

    private function unit(): ?OrgUnit
    {
        $id = $this->input('org_unit_id');

        return is_numeric($id) ? OrgUnit::find((int) $id) : null;
    }

    // Saat mengubah, aturan "bukan pelapor" tetap mengacu pada pelapor asli.
    private function reporter(): User
    {
        return $this->incident()->creator ?? $this->actor();
    }

    private function incident(): ?Incident
    {
        $incident = $this->route('incident');

        return $incident instanceof Incident ? $incident : null;
    }

    private function actor(): User
    {
        $user = $this->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
