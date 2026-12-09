<?php

declare(strict_types=1);

namespace App\Http\Requests\Treatments;

use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Data\TreatmentData;
use App\Domain\Treatments\Enums\TreatmentResponse;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-RT-01, FR-RT-02, FR-RT-07.
class TreatmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $treatment = $this->treatment();

        return $treatment !== null
            ? $this->actor()->can('update', $treatment)
            : $this->actor()->can('create', [RiskTreatment::class, $this->risk()]);
    }

    /**
     * Respons Terima (risk acceptance) hanya memerlukan justifikasi, tanpa rencana aksi (FR-RT-07).
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $base = [
            'response' => ['required', Rule::enum(TreatmentResponse::class)],
            'action_plan' => ['required', 'string', 'max:5000'],
        ];

        if ($this->isAcceptance()) {
            return $base;
        }

        return [
            ...$base,
            'pic_id' => ['required', 'integer', Rule::in(RiskTreatment::picCandidatesFor($this->risk())->pluck('id')->all())],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'expected_output' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['due_date.after_or_equal' => __('treatments.errors.start_before_due')];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'response' => __('treatments.fields.response'),
            'action_plan' => $this->isAcceptance() ? __('treatments.fields.acceptance_justification') : __('treatments.fields.action_plan'),
            'pic_id' => __('treatments.fields.pic'),
            'start_date' => __('treatments.fields.start_date'),
            'due_date' => __('treatments.fields.due_date'),
            'budget' => __('treatments.fields.budget'),
            'expected_output' => __('treatments.fields.expected_output'),
        ];
    }

    public function toData(): TreatmentData
    {
        $validated = $this->validated();
        $response = TreatmentResponse::from($validated['response']);
        $isPlan = $response->requiresActionPlan();

        return new TreatmentData(
            response: $response,
            actionPlan: trim($validated['action_plan']),
            picId: $isPlan ? (int) $validated['pic_id'] : null,
            startDate: $isPlan ? CarbonImmutable::createFromFormat('Y-m-d', $validated['start_date'])->startOfDay() : null,
            dueDate: $isPlan ? CarbonImmutable::createFromFormat('Y-m-d', $validated['due_date'])->startOfDay() : null,
            budget: $isPlan && filled($validated['budget'] ?? null) ? number_format((float) $validated['budget'], 2, '.', '') : null,
            expectedOutput: $isPlan ? trim($validated['expected_output']) : null,
        );
    }

    public function risk(): Risk
    {
        $treatment = $this->treatment();
        if ($treatment !== null) {
            return $treatment->risk;
        }

        $risk = $this->route('risk');
        abort_unless($risk instanceof Risk, 404);

        return $risk;
    }

    private function treatment(): ?RiskTreatment
    {
        $treatment = $this->route('treatment');

        return $treatment instanceof RiskTreatment ? $treatment : null;
    }

    private function isAcceptance(): bool
    {
        return $this->input('response') === TreatmentResponse::Accept->value;
    }

    private function actor(): User
    {
        $user = $this->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
