<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Contexts\Actions\CreateRiskContextAction;
use App\Domain\Contexts\Actions\RenderRiskContextPdfAction;
use App\Domain\Contexts\Data\RiskContextData;
use App\Domain\Contexts\Enums\RiskContextStatus;
use App\Domain\Contexts\Models\RiskContext;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Role;
use App\Domain\Workflow\Exceptions\SelfApprovalException;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-02-01 09:00', 'UTC'));

    $this->unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi']);
    $this->otherUnit = OrgUnit::factory()->create(['code' => 'KEU', 'name' => 'Bagian Keuangan']);
    $this->period = RiskPeriod::factory()->create(['name' => 'Triwulan I 2027', 'start_date' => '2027-01-01', 'end_date' => '2027-01-31']);
    $this->nextPeriod = RiskPeriod::factory()->create(['name' => 'Triwulan II 2027', 'start_date' => '2027-04-01', 'end_date' => '2027-04-30']);

    $this->officer = userWithRole(Role::RiskOfficer);
    $this->officer->orgUnits()->attach($this->unit);
    $this->owner = userWithRole(Role::RiskOwner);
    $this->owner->orgUnits()->attach($this->unit);
});

function contextPayload(object $test, array $extra = []): array
{
    return [
        'org_unit_id' => (string) $test->unit->id,
        'risk_period_id' => (string) $test->period->id,
        'owner_id' => (string) $test->owner->id,
        'objectives' => [
            ['id' => null, 'description' => 'Menurunkan kehilangan air', 'target' => '25', 'measure_unit' => '%', 'source' => 'rkap'],
            ['id' => null, 'description' => 'Air mengalir 24 jam', 'target' => '24', 'measure_unit' => 'jam/hari', 'source' => 'renbis'],
        ],
        'stakeholders' => [['id' => null, 'name' => 'Pelanggan', 'type' => 'external', 'relationship' => 'Menerima layanan air']],
        'regulations' => [['id' => null, 'name' => 'SOP Distribusi', 'provision' => 'Pemeriksaan tekanan harian']],
        ...$extra,
    ];
}

function makeContext(object $test, ?RiskPeriod $period = null): RiskContext
{
    $payload = contextPayload($test);

    return app(CreateRiskContextAction::class)->execute(
        $test->unit,
        $period ?? $test->period,
        new RiskContextData($test->owner->id, $payload['objectives'], $payload['stakeholders'], $payload['regulations']),
        $test->officer,
    );
}

function transitionContext(object $test, RiskContext $context, string $action, array $data = [])
{
    return $test->post(route('workflow.transition', ['type' => 'risk_context', 'id' => $context->id, 'action' => $action]), $data);
}

function approveContext(object $test, RiskContext $context): RiskContext
{
    $test->actingAs($test->officer);
    transitionContext($test, $context, 'submit')->assertSessionHas('status');
    $test->actingAs($test->owner);
    transitionContext($test, $context, 'approve')->assertSessionHas('status');

    return $context->refresh();
}

function rowsFor(RiskContext $context): array
{
    return [
        'owner_id' => (string) $context->owner_id,
        'objectives' => $context->objectives()->get()->map(fn ($row) => ['id' => $row->id, 'description' => $row->description, 'target' => $row->target, 'measure_unit' => $row->measure_unit, 'source' => $row->source->value])->all(),
        'stakeholders' => $context->stakeholders()->get()->map(fn ($row) => ['id' => $row->id, 'name' => $row->name, 'type' => $row->type->value, 'relationship' => $row->relationship])->all(),
        'regulations' => $context->regulations()->get()->map(fn ($row) => ['id' => $row->id, 'name' => $row->name, 'provision' => $row->provision])->all(),
    ];
}

it('stores a context as draft with its rows and audits them', function () {
    $this->actingAs($this->officer)->post(route('contexts.store'), contextPayload($this))->assertSessionHasNoErrors();

    $context = RiskContext::query()->sole();
    expect($context->status)->toBe(RiskContextStatus::Draft)
        ->and($context->created_by)->toBe($this->officer->id)
        ->and($context->objectives->pluck('description')->all())->toBe(['Menurunkan kehilangan air', 'Air mengalir 24 jam'])
        ->and($context->stakeholders)->toHaveCount(1)
        ->and($context->regulations)->toHaveCount(1);

    $audited = AuditLog::query()->pluck('auditable_type')->unique();
    foreach (['risk_context', 'risk_context_objective', 'risk_context_stakeholder', 'risk_context_regulation'] as $entity) {
        expect($audited)->toContain($entity)
            ->and(__('audit.entities.'.$entity, [], 'id'))->not->toBe('audit.entities.'.$entity)
            ->and(__('audit.entities.'.$entity, [], 'en'))->not->toBe('audit.entities.'.$entity);
    }
});

it('requires every section and rejects unknown choices', function () {
    $this->actingAs($this->officer)->post(route('contexts.store'), contextPayload($this, [
        'objectives' => [['description' => '', 'target' => '', 'source' => 'lain']],
        'stakeholders' => [],
        'regulations' => [['name' => 'SOP', 'provision' => '']],
    ]))->assertSessionHasErrors(['objectives.0.description', 'objectives.0.target', 'objectives.0.source', 'stakeholders', 'regulations.0.provision']);
});

it('allows one context per unit and period, on open periods only', function () {
    makeContext($this);

    $this->actingAs($this->officer)->post(route('contexts.store'), contextPayload($this))->assertSessionHasErrors('risk_period_id');

    $closed = RiskPeriod::factory()->closed()->create(['start_date' => '2026-01-01', 'end_date' => '2026-01-31']);
    $this->post(route('contexts.store'), contextPayload($this, ['risk_period_id' => (string) $closed->id]))->assertSessionHasErrors('risk_period_id');
});

it('goes through submit, return, approve, and revision (BR-04)', function () {
    $context = makeContext($this);

    $this->actingAs($this->officer);
    transitionContext($this, $context, 'submit')->assertSessionHas('status');
    $this->get(route('contexts.edit', $context))->assertForbidden();
    expect(inboxTitles($this, $this->owner))->toContain('DST · Triwulan I 2027');

    $this->actingAs($this->owner);
    transitionContext($this, $context, 'return')->assertSessionHasErrors('comment');
    transitionContext($this, $context, 'return', ['comment' => 'Lengkapi target'])->assertSessionHas('status');
    expect($context->refresh()->status)->toBe(RiskContextStatus::Returned)
        ->and(inboxTitles($this, $this->officer, 'returned'))->toContain('DST · Triwulan I 2027');

    approveContext($this, $context);
    expect($context->status)->toBe(RiskContextStatus::Approved);

    $this->actingAs($this->officer)->put(route('contexts.update', $context), rowsFor($context))->assertForbidden();
    transitionContext($this, $context, 'revise', ['comment' => 'Target RKAP berubah'])->assertSessionHas('status');
    expect($context->refresh()->status)->toBe(RiskContextStatus::Draft);
});

it('does not let the maker approve (BR-06)', function () {
    $this->officer->assignRole(Role::RiskOwner->value);
    $context = makeContext($this);
    $context->fill(['owner_id' => $this->officer->id])->save();

    $this->actingAs($this->officer);
    transitionContext($this, $context, 'submit')->assertSessionHas('status');
    transitionContext($this, $context, 'approve')->assertForbidden();

    expect(fn () => app(App\Domain\Workflow\Actions\ApproveAction::class)->execute($context->refresh(), $this->officer))->toThrow(SelfApprovalException::class)
        ->and($context->refresh()->status)->toBe(RiskContextStatus::Submitted);
});

it('hides contexts of other units (FR-UM-06)', function () {
    $context = makeContext($this);
    $outsider = userWithRole(Role::RiskOfficer);
    $outsider->orgUnits()->attach($this->otherUnit);

    $this->actingAs($outsider)->get(route('contexts.show', $context))->assertForbidden();
    $this->get(route('contexts.pdf', $context))->assertForbidden();
    $this->get(route('contexts.edit', $context))->assertForbidden();
    $this->delete(route('contexts.destroy', $context))->assertForbidden();
    transitionContext($this, $context, 'submit')->assertForbidden();
    $this->get(route('contexts.index'))->assertInertia(fn (Assert $page) => $page->component('contexts/index')->has('contexts.data', 0));
    $this->get(route('contexts.create', ['from' => $context->id]))->assertInertia(fn (Assert $page) => $page->where('copiedFrom', null)->has('values.objectives', 0));
    $this->post(route('contexts.store'), contextPayload($this))->assertSessionHasErrors('org_unit_id');

    $this->actingAs(userWithRole(Role::Spi))->get(route('contexts.show', $context))
        ->assertInertia(fn (Assert $page) => $page->component('contexts/show')->where('can.update', false)->where('can.copy', false)->has('workflow.actions', 0));
    $this->actingAs(userWithRole(Role::SuperAdmin))->get(route('contexts.index'))->assertForbidden();
});

it('locks the context when its period is closed (BR-05)', function () {
    $context = makeContext($this);
    $this->period->forceFill(['status' => 'closed'])->save();

    $this->actingAs($this->officer)->get(route('contexts.edit', $context))->assertForbidden();
    $this->delete(route('contexts.destroy', $context))->assertForbidden();
    transitionContext($this, $context, 'submit')->assertForbidden();
});

it('copies an earlier context as a new draft without touching the source (FR-CTX-02)', function () {
    $source = approveContext($this, makeContext($this));

    $values = [];
    $this->actingAs($this->officer)->get(route('contexts.create', ['from' => $source->id]))
        ->assertInertia(function (Assert $page) use (&$values) {
            $page->component('contexts/form')->where('copiedFrom', 'Triwulan I 2027')->where('values.risk_period_id', '')->where('values.objectives.0.id', null);
            $values = $page->toArray()['props']['values'];
        });
    $this->post(route('contexts.store'), [...$values, 'risk_period_id' => (string) $this->nextPeriod->id])->assertSessionHasNoErrors();

    $copy = RiskContext::query()->whereKeyNot($source->id)->sole();
    expect($copy->status)->toBe(RiskContextStatus::Draft)
        ->and($copy->objectives->pluck('description')->all())->toBe($source->objectives->pluck('description')->all())
        ->and($copy->objectives->pluck('id')->intersect($source->objectives->pluck('id')))->toBeEmpty()
        ->and($source->refresh()->status)->toBe(RiskContextStatus::Approved);
});

describe('risk objectives (FR-CTX-03)', function () {
    beforeEach(function () {
        $this->category = RiskCategory::factory()->create();
        $this->area = ProcessArea::query()->firstOrCreate(['name' => 'Distribusi Uji']);
        $this->riskPayload = fn (array $extra = []): array => [
            'title' => 'Pipa bocor',
            'org_unit_id' => (string) $this->unit->id,
            'risk_category_id' => (string) $this->category->id,
            'process_area_id' => (string) $this->area->id,
            'owner_id' => (string) $this->owner->id,
            'identified_at' => '2027-01-20',
            'causes' => ['Pipa tua'],
            'cause_types' => ['C'],
            'impacts' => ['Aliran terhenti'],
            ...$extra,
        ];
    });

    it('warns but still saves a risk when the unit has no approved context', function () {
        makeContext($this);

        $this->actingAs($this->officer)->get(route('risks.create'))
            ->assertInertia(fn (Assert $page) => $page->where('unitsWithContext', [])->where('options.objectives', []));
        $this->post(route('risks.store'), ($this->riskPayload)(['objective' => 'Teks lama']))->assertSessionHasNoErrors();

        expect(Risk::query()->sole())->risk_context_objective_id->toBeNull()->objective->toBe('Teks lama');
    });

    it('offers objectives of the latest approved context of the unit only', function () {
        $old = approveContext($this, makeContext($this));
        $new = approveContext($this, makeContext($this, $this->nextPeriod));

        $this->actingAs($this->officer)->get(route('risks.create'))->assertInertia(fn (Assert $page) => $page
            ->where('unitsWithContext', [(string) $this->unit->id])
            ->has('options.objectives.'.$this->unit->id, 2)
            ->where('options.objectives.'.$this->unit->id.'.0.value', (string) $new->objectives[0]->id));

        $this->post(route('risks.store'), ($this->riskPayload)(['risk_context_objective_id' => (string) $old->objectives[0]->id]))->assertSessionHasErrors('risk_context_objective_id');
        $this->post(route('risks.store'), ($this->riskPayload)(['risk_context_objective_id' => (string) $new->objectives[1]->id]))->assertSessionHasNoErrors();

        $risk = Risk::query()->sole();
        expect($risk->risk_context_objective_id)->toBe($new->objectives[1]->id);
        $this->get(route('risks.show', $risk))->assertInertia(fn (Assert $page) => $page->where('risk.contextObjective.summary', 'Air mengalir 24 jam (24 jam/hari)'));
    });

    it('keeps the linked objective while its context is revised and protects it from removal', function () {
        $context = approveContext($this, makeContext($this));
        $linked = $context->objectives[1];
        $this->actingAs($this->officer)->post(route('risks.store'), ($this->riskPayload)(['risk_context_objective_id' => (string) $linked->id]))->assertSessionHasNoErrors();
        $risk = Risk::query()->sole();

        transitionContext($this, $context, 'revise', ['comment' => 'Perbaikan'])->assertSessionHas('status');
        $this->put(route('risks.update', $risk), ($this->riskPayload)(['risk_context_objective_id' => (string) $linked->id]))->assertSessionHasNoErrors();

        // Menghapus sasaran pertama tidak boleh menggeser tautan risiko ke sasaran lain.
        $rows = rowsFor($context);
        $this->put(route('contexts.update', $context), [...$rows, 'objectives' => [$rows['objectives'][1]]])->assertSessionHasNoErrors();
        expect($risk->refresh()->contextObjective->description)->toBe('Air mengalir 24 jam');

        $this->put(route('contexts.update', $context), [...$rows, 'objectives' => [[...$rows['objectives'][0], 'id' => null]]])
            ->assertSessionHasErrors(['objectives' => __('contexts.errors.objective_in_use', ['codes' => $risk->code])]);
        expect($linked->fresh())->not->toBeNull();
    });
});

it('deletes only contexts without approval history, unless rejected', function () {
    $context = makeContext($this);
    $this->actingAs($this->officer);
    transitionContext($this, $context, 'submit');
    $this->actingAs($this->owner);
    transitionContext($this, $context, 'return', ['comment' => 'Perbaiki']);
    $this->actingAs($this->officer)->delete(route('contexts.destroy', $context))->assertForbidden();

    transitionContext($this, $context, 'submit');
    $this->actingAs($this->owner);
    transitionContext($this, $context, 'reject', ['comment' => 'Susun ulang']);
    $this->actingAs($this->officer)->delete(route('contexts.destroy', $context))->assertRedirect(route('contexts.index'));
    expect(RiskContext::query()->count())->toBe(0);
});

it('prints the approval record without signature lines (FR-CTX-04)', function () {
    $context = makeContext($this);
    $render = fn (): string => view('contexts.pdf', [...app(RenderRiskContextPdfAction::class)->viewData($context), 'organization' => 'Perumda Uji'])->render();

    expect($render())->toContain('DRAFT')->not->toContain(__('contexts.pdf.electronic'));

    approveContext($this, $context);
    expect($render())->not->toContain('DRAFT - ')
        ->toContain(__('contexts.pdf.electronic'), $this->owner->username, __('users.roles.risk-owner'), 'Triwulan I 2027')
        ->toContain(__('contexts.pdf.matrix'), __('contexts.pdf.printed_at'))
        ->not->toContain('(....');

    $response = $this->actingAs($this->officer)->get(route('contexts.pdf', $context))->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($response->getContent())->toStartWith('%PDF');
});

it('keeps a period that is used by a context', function () {
    makeContext($this);

    $this->actingAs(userWithRole(Role::RiskAdmin))->delete(route('master-data.periods.destroy', $this->period))->assertSessionHas('error');
    expect($this->period->fresh())->not->toBeNull();
});
