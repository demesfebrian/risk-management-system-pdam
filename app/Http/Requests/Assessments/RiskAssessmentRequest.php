<?php

declare(strict_types=1);

namespace App\Http\Requests\Assessments;

use App\Domain\Assessments\Data\ControlData;
use App\Domain\Assessments\Data\RiskAssessmentData;
use App\Domain\Assessments\Data\ScoreInput;
use App\Domain\Assessments\Enums\ControlDesign;
use App\Domain\Assessments\Enums\ControlEffectiveness;
use App\Domain\Assessments\Enums\ControlType;
use App\Domain\Assessments\Enums\ScoreType;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Assessments\Support\AssessmentPeriods;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Models\Risk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use LogicException;

// FR-RA-01..06. Dipakai untuk membuat (route {risk}) dan mengubah (route {assessment}) penilaian.
class RiskAssessmentRequest extends FormRequest
{
    // Diperiksa sebelum validasi agar pengguna tanpa hak tidak menerima pesan validasi.
    public function authorize(): bool
    {
        $user = $this->user();
        $risk = $this->route('risk');
        $assessment = $this->route('assessment');

        return match (true) {
            $user === null => false,
            $risk instanceof Risk => $user->can('create', [RiskAssessment::class, $risk]),
            $assessment instanceof RiskAssessment => $user->can('update', $assessment),
            default => false,
        };
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $matrix = RiskMatrix::active();
        $likelihoodMax = $matrix->likelihood_size ?? 0;
        $impactMax = $matrix->impact_size ?? 0;

        $rules = [
            'with_target' => ['boolean'],
            'controls' => ['array', 'max:'.RiskAssessment::MAX_CONTROLS],
            'controls.*.name' => ['required', 'string', 'max:255'],
            'controls.*.type' => ['required', Rule::enum(ControlType::class)],
            'controls.*.design' => ['required', Rule::enum(ControlDesign::class)],
            'controls.*.effectiveness' => ['required', Rule::enum(ControlEffectiveness::class)],
            'controls.*.description' => ['nullable', 'string', 'max:1000'],
        ];

        $risk = $this->route('risk');
        if ($risk instanceof Risk) {
            $rules['period_id'] = ['required', 'integer', Rule::in(AssessmentPeriods::available($risk)->pluck('id')->all())];
        }

        foreach (ScoreType::cases() as $type) {
            if ($type === ScoreType::Target && ! $this->boolean('with_target')) {
                continue;
            }

            $rules["scores.{$type->value}.likelihood"] = ['required', 'integer', 'between:1,'.$likelihoodMax];
            $rules["scores.{$type->value}.impact"] = ['required', 'integer', 'between:1,'.$impactMax];
            // FR-RA-05: setiap skor wajib disertai justifikasi tertulis.
            $rules["scores.{$type->value}.justification"] = ['required', 'string', 'max:2000'];
        }

        // BR-02: residual di atas inheren wajib disertai alasan.
        $rules['residual_increase_reason'] = $this->residualIncreased()
            ? ['required', 'string', 'max:2000']
            : ['nullable', 'string', 'max:2000'];

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $names = [
            'period_id' => __('assessments.fields.period'),
            'residual_increase_reason' => __('assessments.fields.residual_increase_reason'),
            'controls.*.name' => __('assessments.fields.control_name'),
            'controls.*.type' => __('assessments.fields.control_type'),
            'controls.*.design' => __('assessments.fields.control_design'),
            'controls.*.effectiveness' => __('assessments.fields.effectiveness'),
            'controls.*.description' => __('assessments.fields.control_description'),
        ];

        foreach (ScoreType::cases() as $type) {
            $names["scores.{$type->value}.likelihood"] = __('assessments.fields.likelihood').' '.mb_strtolower($type->label());
            $names["scores.{$type->value}.impact"] = __('assessments.fields.impact').' '.mb_strtolower($type->label());
            $names["scores.{$type->value}.justification"] = __('assessments.fields.justification').' '.mb_strtolower($type->label());
        }

        return $names;
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            foreach ((array) $this->input('controls', []) as $index => $control) {
                $design = ControlDesign::tryFrom((string) ($control['design'] ?? ''));
                $effectiveness = ControlEffectiveness::tryFrom((string) ($control['effectiveness'] ?? ''));

                if ($design !== null && $effectiveness !== null && ! $design->allows($effectiveness)) {
                    $validator->errors()->add("controls.{$index}.effectiveness", __('assessments.errors.design_missing_effective'));
                }
            }
        }];
    }

    public function period(): RiskPeriod
    {
        return RiskPeriod::findOrFail($this->integer('period_id'));
    }

    public function toData(): RiskAssessmentData
    {
        $validated = $this->validated();

        return new RiskAssessmentData(
            inherent: self::scoreInput($validated, ScoreType::Inherent),
            residual: self::scoreInput($validated, ScoreType::Residual),
            target: $this->boolean('with_target') ? self::scoreInput($validated, ScoreType::Target) : null,
            controls: array_map(fn (array $control): ControlData => new ControlData(
                name: $control['name'],
                type: ControlType::from($control['type']),
                design: ControlDesign::from($control['design']),
                effectiveness: ControlEffectiveness::from($control['effectiveness']),
                description: (string) ($control['description'] ?? ''),
            ), array_values($validated['controls'] ?? [])),
            residualIncreaseReason: (string) ($validated['residual_increase_reason'] ?? ''),
        );
    }

    private function residualIncreased(): bool
    {
        // BR-02 membandingkan besaran dari sel matriks aktif, bukan hasil kali.
        $matrix = RiskMatrix::active();
        $score = function (string $type) use ($matrix): ?int {
            if ($matrix === null || ! is_numeric($this->input("scores.$type.likelihood")) || ! is_numeric($this->input("scores.$type.impact"))) {
                return null;
            }

            try {
                return $matrix->scoreFor((int) $this->input("scores.$type.likelihood"), (int) $this->input("scores.$type.impact"));
            } catch (LogicException) {
                return null;
            }
        };

        $inherent = $score(ScoreType::Inherent->value);
        $residual = $score(ScoreType::Residual->value);

        return $inherent !== null && $residual !== null && $residual > $inherent;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private static function scoreInput(array $validated, ScoreType $type): ScoreInput
    {
        $score = $validated['scores'][$type->value];

        return new ScoreInput(
            likelihood: (int) $score['likelihood'],
            impact: (int) $score['impact'],
            justification: (string) $score['justification'],
        );
    }
}
