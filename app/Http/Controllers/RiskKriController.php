<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Kri\Actions\AssignKriAction;
use App\Domain\Kri\Actions\DeleteRiskKriAction;
use App\Domain\Kri\Actions\RecordKriValueAction;
use App\Domain\Kri\Actions\UpdateRiskKriAction;
use App\Domain\Kri\Enums\KriStatus;
use App\Domain\Kri\Enums\RiskKriStatus;
use App\Domain\Kri\Models\Kri;
use App\Domain\Kri\Models\KriValue;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Kri\Support\AvailableKris;
use App\Domain\Kri\Support\KriNumber;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Risks\Models\Risk;
use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Users\Models\User;
use App\Http\Inertia\Translations;
use App\Http\Presenters\Present;
use App\Http\Presenters\RowPresenter;
use App\Http\Requests\Kri\KriValueRequest;
use App\Http\Requests\Kri\RiskKriRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

// FR-KRI-01..05: KRI per risiko, ambang batas, dan nilai berkala.
class RiskKriController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', RiskKri::class);
        $user = $this->actor($request);

        $filters = [
            'search' => $request->string('search')->trim()->toString(),
            'unit' => $request->string('unit')->toString(),
            'status' => $request->string('status')->toString(),
            'signal' => $request->string('signal')->toString(),
        ];
        $unitId = ctype_digit($filters['unit']) ? (int) $filters['unit'] : null;

        $riskKris = RiskKri::query()
            ->visibleTo($user)
            ->when($filters['search'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['search'].'%';
                $query->where(fn (Builder $inner) => $inner
                    ->whereHas('kri', fn (Builder $kri) => $kri->where('name', 'like', $term)->orWhere('code', 'like', $term))
                    ->orWhereHas('risk', fn (Builder $risk) => $risk->where('code', 'like', $term)));
            })
            ->when($unitId, fn (Builder $query, int $id) => $query->whereHas('risk', fn (Builder $risk) => $risk->whereIn('org_unit_id', OrgUnit::withDescendantIds([$id]))))
            ->when(RiskKriStatus::tryFrom($filters['status']), fn (Builder $query, RiskKriStatus $status) => $query->where('status', $status))
            ->when(KriStatus::tryFrom($filters['signal']), fn (Builder $query, KriStatus $signal) => $query->withLatestStatus($signal))
            ->with(['risk', 'kri', 'latestValue'])
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('kri/index', [
            'pageTranslations' => Translations::groups(['kri', 'risks']),
            'filters' => $filters,
            'options' => [
                'units' => Present::unitFilterOptions($user),
                'statuses' => Present::options(RiskKriStatus::cases()),
                'signals' => Present::options(KriStatus::cases()),
            ],
            'kris' => [
                'data' => RowPresenter::kris($riskKris->getCollection()),
                'meta' => Present::pagination($riskKris),
            ],
            'can' => ['import' => $user->can('importValues', RiskKri::class)],
            'urls' => ['index' => route('kri.index'), 'import' => route('kri.import')],
        ]);
    }

    public function create(Risk $risk): Response
    {
        Gate::authorize('create', [RiskKri::class, $risk]);

        return $this->form($risk, null, ['kri_id' => '', 'yellow_threshold' => '', 'red_threshold' => '', 'responsible_id' => '']);
    }

    public function store(RiskKriRequest $request, Risk $risk, AssignKriAction $assignKri): RedirectResponse
    {
        $riskKri = $assignKri->execute($risk, Kri::findOrFail((int) $request->validated('kri_id')), $request->yellow(), $request->red(), $this->actor($request), $request->responsibleId());

        return to_route('kri.show', $riskKri)->with('status', __('kri.flash.assigned'));
    }

    public function show(Request $request, RiskKri $riskKri): Response
    {
        Gate::authorize('view', $riskKri);
        $user = $this->actor($request);

        $riskKri->load(['risk.owner', 'kri', 'creator', 'responsible', 'values.creator']);
        $kri = $riskKri->kri;
        $values = $riskKri->values;
        $latest = $values->last();
        $timezone = (string) config('app.display_timezone');

        return Inertia::render('kri/show', [
            'pageTranslations' => Translations::groups(['kri', 'treatments', 'workflow']),
            'riskKri' => [
                'id' => $riskKri->id,
                'name' => $kri->name,
                'code' => $kri->code,
                'description' => $kri->description,
                'unit' => $kri->unit,
                'frequency' => $kri->frequency->label(),
                'direction' => $kri->direction->label(),
                'source' => $kri->source,
                'yellowThreshold' => KriNumber::format($riskKri->yellow_threshold),
                'redThreshold' => KriNumber::format($riskKri->red_threshold),
                'hasThresholds' => $riskKri->yellow_threshold !== null,
                'responsible' => $riskKri->responsibleUser()->name,
                'responsibleIsOwner' => $riskKri->responsible_id === null,
                'creator' => $riskKri->creator->name,
                'createdAt' => Present::dateTime($riskKri->created_at),
                'status' => Present::status($riskKri->status),
                'signal' => $latest !== null ? Present::status($latest->status) : null,
                'acceptsValues' => $riskKri->acceptsValues(),
                'periodHelp' => __('kri.help.period', ['frequency' => mb_strtolower($kri->frequency->label())]),
            ],
            'risk' => ['code' => $riskKri->risk->code, 'title' => $riskKri->risk->title, 'href' => route('risks.show', $riskKri->risk)],
            // FR-KRI-05: satu seri nilai per periode dengan garis ambang yang berlaku saat ini.
            'chart' => [
                'points' => $values->map(fn (KriValue $value): array => [
                    'period' => $kri->frequency->periodLabel($value->period_start),
                    'value' => (float) $value->value,
                    'display' => KriNumber::format($value->value),
                    'status' => $value->status->label(),
                ])->values()->all(),
                'yellow' => $riskKri->yellow_threshold !== null ? (float) $riskKri->yellow_threshold : null,
                'red' => $riskKri->red_threshold !== null ? (float) $riskKri->red_threshold : null,
            ],
            'values' => $values->sortByDesc('period_start')->values()->map(fn (KriValue $value): array => [
                'id' => $value->id,
                'period' => $kri->frequency->periodLabel($value->period_start),
                'periodDate' => $value->period_start->toDateString(),
                'value' => KriNumber::format($value->value),
                'valueInput' => KriNumber::forInput($value->value),
                'signal' => Present::status($value->status),
                'note' => (string) $value->note,
                'noteShort' => Str::limit((string) $value->note, 60),
                'creator' => $value->creator->name,
                'at' => $value->updated_at->timezone($timezone)->format('d/m/Y'),
            ])->all(),
            'today' => RiskKri::today()->toDateString(),
            'workflow' => Present::workflow($riskKri, $user, $riskKri->risk->owner->name),
            'can' => [
                'update' => $user->can('update', $riskKri),
                'delete' => $user->can('delete', $riskKri),
                'recordValue' => $user->can('recordValue', $riskKri),
            ],
            'urls' => [
                'index' => route('kri.index'),
                'edit' => route('kri.edit', $riskKri),
                'destroy' => route('kri.destroy', $riskKri),
                'storeValue' => route('kri.values.store', $riskKri),
            ],
        ]);
    }

    public function edit(RiskKri $riskKri): Response
    {
        Gate::authorize('update', $riskKri);

        return $this->form($riskKri->risk, $riskKri, [
            'kri_id' => (string) $riskKri->kri_id,
            'yellow_threshold' => KriNumber::forInput($riskKri->yellow_threshold),
            'red_threshold' => KriNumber::forInput($riskKri->red_threshold),
            'responsible_id' => (string) $riskKri->responsible_id,
        ]);
    }

    public function update(RiskKriRequest $request, RiskKri $riskKri, UpdateRiskKriAction $updateRiskKri): RedirectResponse
    {
        $riskKri = $updateRiskKri->execute($riskKri, $request->yellow(), $request->red(), $request->responsibleId());

        return to_route('kri.show', $riskKri)->with('status', __('kri.flash.updated'));
    }

    public function destroy(RiskKri $riskKri, DeleteRiskKriAction $deleteRiskKri): RedirectResponse
    {
        Gate::authorize('delete', $riskKri);

        $risk = $riskKri->risk;
        $deleteRiskKri->execute($riskKri);

        return to_route('risks.show', $risk)->with('status', __('kri.flash.deleted'));
    }

    public function storeValue(KriValueRequest $request, RiskKri $riskKri, RecordKriValueAction $recordValue): RedirectResponse
    {
        try {
            $kriValue = $recordValue->execute($riskKri, $request->periodDate(), $request->value(), $request->note(), $this->actor($request));
        } catch (InvalidArgumentException) {
            return back()->withErrors(['period_date' => __('kri.errors.future_period')])->withInput();
        }

        return back()->with('status', __($kriValue->wasRecentlyCreated ? 'kri.flash.value_recorded' : 'kri.flash.value_corrected', [
            'period' => $kriValue->periodLabel(),
            'status' => $kriValue->status->label(),
        ]));
    }

    /**
     * @param  array<string, string>  $values
     */
    private function form(Risk $risk, ?RiskKri $riskKri, array $values): Response
    {
        $kris = $riskKri !== null ? collect([$riskKri->kri]) : AvailableKris::for($risk);

        return Inertia::render('kri/form', [
            'pageTranslations' => Translations::groups(['kri', 'treatments', 'master-data']),
            'isEdit' => $riskKri !== null,
            'risk' => ['code' => $risk->code, 'title' => $risk->title],
            'values' => $values,
            'responsibles' => RiskTreatment::picCandidatesFor($risk)->map(fn (User $user): array => ['value' => (string) $user->id, 'label' => $user->name])->values()->all(),
            'owner' => $risk->owner->name,
            // Detail tiap KRI dikirim sekaligus agar keterangan arah dan satuan langsung tampil saat dipilih.
            'kris' => $kris->map(fn (Kri $kri): array => [
                'value' => (string) $kri->id,
                'label' => $kri->code.' · '.$kri->name,
                'unit' => $kri->unit,
                'frequency' => $kri->frequency->label(),
                'direction' => $kri->direction->label(),
                'description' => $kri->description,
                'thresholdHelp' => __('kri.help.thresholds.'.$kri->direction->value),
            ])->values()->all(),
            'urls' => [
                'submit' => $riskKri === null ? route('risks.kri.store', $risk) : route('kri.update', $riskKri),
                'cancel' => $riskKri === null ? route('risks.show', $risk) : route('kri.show', $riskKri),
            ],
        ]);
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
