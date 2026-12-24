<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Assessments\Actions\CreateRiskAssessmentAction;
use App\Domain\Assessments\Actions\DeleteRiskAssessmentAction;
use App\Domain\Assessments\Actions\UpdateRiskAssessmentAction;
use App\Domain\Assessments\Enums\ControlDesign;
use App\Domain\Assessments\Enums\ControlEffectiveness;
use App\Domain\Assessments\Enums\ControlType;
use App\Domain\Assessments\Enums\ScoreType;
use App\Domain\Assessments\Exceptions\AssessmentAlreadyExistsException;
use App\Domain\Assessments\Exceptions\ResidualIncreaseNotJustifiedException;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Assessments\Models\RiskControl;
use App\Domain\Assessments\Support\AssessmentPeriods;
use App\Domain\MasterData\Exceptions\PeriodClosedException;
use App\Domain\MasterData\Models\ControlTemplate;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Models\User;
use App\Http\Inertia\Translations;
use App\Http\Presenters\Present;
use App\Http\Requests\Assessments\RiskAssessmentRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

// FR-RA-01..06: penilaian inheren, kontrol, residual, dan target untuk satu periode.
class RiskAssessmentController extends Controller
{
    private const array TRANSLATIONS = ['assessments', 'risks', 'workflow', 'master-data'];

    public function create(Risk $risk): Response
    {
        Gate::authorize('create', [RiskAssessment::class, $risk]);

        $periods = AssessmentPeriods::available($risk);
        $scores = [];
        foreach (ScoreType::cases() as $type) {
            $scores[$type->value] = ['likelihood' => '', 'impact' => '', 'justification' => ''];
        }

        return $this->form($risk, null, $periods->all(), [
            // Periode dipilih otomatis bila hanya ada satu yang belum dinilai.
            'period_id' => $periods->count() === 1 ? (string) $periods->first()?->id : '',
            'scores' => $scores,
            'with_target' => false,
            'controls' => [],
            'residual_increase_reason' => '',
        ]);
    }

    public function store(RiskAssessmentRequest $request, Risk $risk, CreateRiskAssessmentAction $createAssessment): RedirectResponse
    {
        Gate::authorize('create', [RiskAssessment::class, $risk]);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        try {
            $assessment = $createAssessment->execute($risk, $request->period(), $request->toData(), $user);
        } catch (ResidualIncreaseNotJustifiedException) {
            return back()->withErrors(['residual_increase_reason' => __('assessments.errors.residual_increase')]);
        } catch (AssessmentAlreadyExistsException) {
            return back()->withErrors(['period_id' => __('assessments.errors.already_assessed')]);
        } catch (PeriodClosedException $e) {
            return back()->withErrors(['period_id' => __('assessments.errors.period_closed', ['name' => $e->period->name])]);
        }

        return to_route('assessments.show', $assessment)->with('status', __('assessments.flash.saved'));
    }

    public function show(Request $request, RiskAssessment $assessment): Response
    {
        Gate::authorize('view', $assessment);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $assessment->load(['risk.category.parent', 'risk.orgUnit', 'risk.owner', 'period', 'matrix.scales', 'matrix.levels', 'creator', 'scores', 'controls']);
        $risk = $assessment->risk;

        $markers = [];
        foreach (ScoreType::cases() as $type) {
            $score = $assessment->score($type);
            if ($score !== null) {
                $markers[] = ['likelihood' => $score->likelihood, 'impact' => $score->impact, 'label' => __('assessments.markers.'.$type->value)];
            }
        }

        return Inertia::render('assessments/show', [
            'pageTranslations' => Translations::groups(self::TRANSLATIONS),
            'assessment' => [
                'id' => $assessment->id,
                'period' => $assessment->period->name,
                'matrix' => $assessment->matrix->name,
                'appetite' => $assessment->appetite(),
                'exceedsAppetite' => $assessment->exceedsAppetite(),
                'residualIncreaseReason' => $assessment->residual_increase_reason,
                'creator' => $assessment->creator->name,
                'updatedAt' => Present::dateTime($assessment->updated_at),
                'status' => Present::status($assessment->status),
                'scores' => array_map(function (ScoreType $type) use ($assessment): array {
                    $score = $assessment->score($type);

                    return [
                        'type' => $type->value,
                        'label' => $type->label(),
                        'score' => Present::score($score),
                        'likelihood' => $score?->likelihood,
                        'impact' => $score?->impact,
                        'justification' => $score?->justification,
                    ];
                }, ScoreType::cases()),
                'controls' => $assessment->controls->map(fn (RiskControl $control): array => [
                    'id' => $control->id,
                    'name' => $control->name,
                    'description' => $control->description,
                    'type' => $control->type->label(),
                    'design' => $control->design?->value,
                    'effectiveness' => Present::status($control->effectiveness),
                ])->all(),
            ],
            'risk' => ['code' => $risk->code, 'title' => $risk->title, 'href' => route('risks.show', $risk)],
            'heatMap' => ['matrix' => Present::matrix($assessment->matrix), 'markers' => $markers],
            'workflow' => Present::workflow($assessment, $user, $risk->owner->name),
            'can' => [
                'update' => $user->can('update', $assessment),
                'delete' => $user->can('delete', $assessment),
            ],
            'urls' => [
                'risks' => route('risks.index'),
                'edit' => route('assessments.edit', $assessment),
                'destroy' => route('assessments.destroy', $assessment),
            ],
        ]);
    }

    public function edit(RiskAssessment $assessment): Response
    {
        Gate::authorize('update', $assessment);

        $assessment->load(['risk', 'period', 'scores', 'controls']);

        $scores = [];
        foreach (ScoreType::cases() as $type) {
            $score = $assessment->score($type);
            $scores[$type->value] = [
                'likelihood' => $score !== null ? (string) $score->likelihood : '',
                'impact' => $score !== null ? (string) $score->impact : '',
                'justification' => $score->justification ?? '',
            ];
        }

        return $this->form($assessment->risk, $assessment, [], [
            'period_id' => (string) $assessment->risk_period_id,
            'scores' => $scores,
            'with_target' => $assessment->score(ScoreType::Target) !== null,
            'controls' => $assessment->controls->map(fn (RiskControl $control): array => [
                'name' => $control->name,
                'type' => $control->type->value,
                'design' => $control->design !== null ? $control->design->value : '',
                'effectiveness' => $control->effectiveness->value,
                'description' => (string) $control->description,
            ])->values()->all(),
            'residual_increase_reason' => (string) $assessment->residual_increase_reason,
        ]);
    }

    public function update(RiskAssessmentRequest $request, RiskAssessment $assessment, UpdateRiskAssessmentAction $updateAssessment): RedirectResponse
    {
        Gate::authorize('update', $assessment);

        try {
            $assessment = $updateAssessment->execute($assessment, $request->toData());
        } catch (ResidualIncreaseNotJustifiedException) {
            return back()->withErrors(['residual_increase_reason' => __('assessments.errors.residual_increase')]);
        } catch (PeriodClosedException $e) {
            return back()->withErrors(['period_id' => __('assessments.errors.period_closed', ['name' => $e->period->name])]);
        }

        return to_route('assessments.show', $assessment)->with('status', __('assessments.flash.saved'));
    }

    public function destroy(RiskAssessment $assessment, DeleteRiskAssessmentAction $deleteAssessment): RedirectResponse
    {
        Gate::authorize('delete', $assessment);

        $risk = $assessment->risk;
        $period = $assessment->period->name;
        $deleteAssessment->execute($assessment);

        return to_route('risks.show', $risk)->with('status', __('assessments.flash.deleted', ['period' => $period]));
    }

    /**
     * @param  list<RiskPeriod>  $periods
     * @param  array<string, mixed>  $values
     */
    private function form(Risk $risk, ?RiskAssessment $assessment, array $periods, array $values): Response
    {
        $matrix = RiskMatrix::active();
        $matrix?->loadMissing(['scales', 'levels', 'cells']);
        $risk->loadMissing('category.parent');

        return Inertia::render('assessments/form', [
            'pageTranslations' => Translations::groups(self::TRANSLATIONS),
            'risk' => ['code' => $risk->code, 'title' => $risk->title, 'href' => route('risks.show', $risk)],
            'assessment' => $assessment === null ? null : ['period' => $assessment->period->name],
            'values' => $values,
            'matrix' => $matrix !== null ? Present::matrix($matrix) : null,
            'appetite' => $risk->category->effectiveAppetite(),
            'maxControls' => RiskAssessment::MAX_CONTROLS,
            'scoreTypes' => array_map(fn (ScoreType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
                'required' => $type->isRequired(),
            ], ScoreType::cases()),
            'options' => [
                'periods' => array_map(fn (RiskPeriod $period): array => [
                    'value' => (string) $period->id,
                    'label' => $period->name.' ('.$period->start_date->format('d/m/Y').' – '.$period->end_date->format('d/m/Y').')',
                ], $periods),
                'controlTypes' => array_map(fn (ControlType $type): array => ['value' => $type->value, 'label' => $type->label()], ControlType::cases()),
                'designs' => array_map(fn (ControlDesign $option): array => ['value' => $option->value, 'label' => $option->label()], ControlDesign::cases()),
                'effectiveness' => array_map(fn (ControlEffectiveness $option): array => ['value' => $option->value, 'label' => $option->label()], ControlEffectiveness::cases()),
            ],
            'library' => ControlTemplate::query()->where('is_active', true)->orderBy('code')->get()->map(fn (ControlTemplate $template): array => [
                'value' => (string) $template->id,
                'label' => $template->code.' · '.$template->name,
                'name' => $template->name,
                'type' => $template->type->value,
                'description' => $template->description ?? '',
            ])->all(),
            'defaults' => [
                'controlType' => ControlType::Preventive->value,
                'effectiveness' => ControlEffectiveness::Effective->value,
                'missingDesign' => ControlDesign::Missing->value,
                'ineffective' => ControlEffectiveness::Ineffective->value,
            ],
            'urls' => [
                'risks' => route('risks.index'),
                'submit' => $assessment === null ? route('risks.assessments.store', $risk) : route('assessments.update', $assessment),
                'cancel' => $assessment === null ? route('risks.show', $risk) : route('assessments.show', $assessment),
            ],
        ]);
    }
}
