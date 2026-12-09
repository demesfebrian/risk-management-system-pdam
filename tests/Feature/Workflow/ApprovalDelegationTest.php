<?php

declare(strict_types=1);

use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Notifications\Notifications\WorkflowNotification;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Actions\ApproveAction;
use App\Domain\Workflow\Actions\SubmitForApprovalAction;
use App\Domain\Workflow\Exceptions\NotApproverException;
use App\Domain\Workflow\Exceptions\SelfApprovalException;
use App\Domain\Workflow\Models\ApprovalDelegation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

// 2027-03-15 adalah hari Senin.
beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-15 05:00', 'UTC'));

    $this->unit = OrgUnit::factory()->create(['name' => 'Bagian Distribusi']);
    $this->otherUnit = OrgUnit::factory()->create(['name' => 'Bagian Produksi']);
    $category = RiskCategory::factory()->create();

    $this->officer = userWithRole(Role::RiskOfficer);
    $this->officer->orgUnits()->attach($this->unit);
    $this->owner = userWithRole(Role::RiskOwner, ['name' => 'Budi Owner']);
    $this->owner->orgUnits()->attach($this->unit);
    $this->delegate = userWithRole(Role::RiskOwner, ['name' => 'Sari Delegate']);
    $this->delegate->orgUnits()->attach($this->otherUnit);
    $this->admin = userWithRole(Role::RiskAdmin);

    $this->risk = Risk::factory()->create([
        'org_unit_id' => $this->unit->id,
        'risk_category_id' => $category->id,
        'owner_id' => $this->owner->id,
        'created_by' => $this->officer->id,
    ]);
    app(SubmitForApprovalAction::class)->execute($this->risk, $this->officer);
});

/**
 * @param  array<string, mixed>  $attributes
 */
function delegation(User $from, User $to, string $start = '2027-03-15', string $end = '2027-03-19', array $attributes = []): ApprovalDelegation
{
    $delegation = ApprovalDelegation::create(['delegator_id' => $from->id, 'delegate_id' => $to->id, 'starts_on' => $start, 'ends_on' => $end]);
    $delegation->forceFill($attributes)->save();

    return $delegation;
}

/**
 * @return array<string, mixed>
 */
function delegationPayload(object $test, array $overrides = []): array
{
    return ['delegate_id' => $test->delegate->id, 'starts_on' => '2027-03-16', 'ends_on' => '2027-03-20', 'reason' => 'Cuti tahunan', ...$overrides];
}

it('gives the delegate the approver authority while the delegation is active (FR-UM-08)', function () {
    expect($this->delegate->can('approve', $this->risk))->toBeFalse();

    delegation($this->owner, $this->delegate);

    expect($this->delegate->can('approve', $this->risk))->toBeTrue()
        ->and($this->delegate->can('sendBack', $this->risk))->toBeTrue()
        ->and($this->delegate->can('reject', $this->risk))->toBeTrue()
        ->and($this->owner->can('approve', $this->risk))->toBeTrue();
});

it('lets the delegate approve and records the delegate as the actor', function () {
    delegation($this->owner, $this->delegate);

    $approval = app(ApproveAction::class)->execute($this->risk, $this->delegate);

    expect($approval->user_id)->toBe($this->delegate->id)
        ->and($this->risk->refresh()->status->value)->toBe('approved');
});

it('refuses the delegate before the start, after the end, and once revoked', function (string $start, string $end, array $attributes) {
    delegation($this->owner, $this->delegate, $start, $end, $attributes);

    expect($this->delegate->can('approve', $this->risk))->toBeFalse();
    app(ApproveAction::class)->execute($this->risk, $this->delegate);
})->throws(NotApproverException::class)->with([
    'not started' => ['2027-03-16', '2027-03-19', []],
    'ended' => ['2027-03-08', '2027-03-12', []],
    'revoked' => ['2027-03-15', '2027-03-19', ['revoked_at' => '2027-03-15 01:00:00']],
]);

it('covers the first and the last day of the period', function () {
    delegation($this->owner, $this->delegate, '2027-03-15', '2027-03-15');
    expect($this->delegate->can('approve', $this->risk))->toBeTrue();

    $this->travelTo(CarbonImmutable::parse('2027-03-16 05:00', 'UTC'));
    expect($this->delegate->can('approve', $this->risk))->toBeFalse();
});

it('keeps the maker from approving their own data through a delegation (BR-06)', function () {
    $ownRisk = Risk::factory()->create([
        'org_unit_id' => $this->unit->id,
        'risk_category_id' => $this->risk->risk_category_id,
        'owner_id' => $this->owner->id,
        'created_by' => $this->delegate->id,
    ]);
    $ownRisk->forceFill(['status' => 'submitted'])->save();
    delegation($this->owner, $this->delegate);

    expect($this->delegate->can('approve', $ownRisk))->toBeFalse();
    app(ApproveAction::class)->execute($ownRisk, $this->delegate);
})->throws(SelfApprovalException::class);

it('does not chain delegations', function () {
    $third = userWithRole(Role::RiskOwner);
    delegation($this->owner, $this->delegate);
    delegation($this->delegate, $third);

    expect($third->can('approve', $this->risk))->toBeFalse();
});

it('shows the delegated items in the inbox and opens the delegator unit data', function () {
    expect($this->delegate->can('view', $this->risk))->toBeFalse();

    delegation($this->owner, $this->delegate);
    $user = User::find($this->delegate->id);

    expect($user->can('view', $this->risk))->toBeTrue();
    expect(inboxTitles($this, $user))->toContain($this->risk->workflowTitle());

    $this->travelTo(CarbonImmutable::parse('2027-03-22 05:00', 'UTC'));
    expect(User::find($this->delegate->id)->can('view', $this->risk))->toBeFalse();
});

it('notifies the delegate when an item is submitted during the delegation', function () {
    Notification::fake();
    delegation($this->owner, $this->delegate);
    $second = Risk::factory()->create([
        'org_unit_id' => $this->unit->id,
        'risk_category_id' => $this->risk->risk_category_id,
        'owner_id' => $this->owner->id,
        'created_by' => $this->officer->id,
    ]);

    app(SubmitForApprovalAction::class)->execute($second, $this->officer);

    Notification::assertSentTo($this->owner, WorkflowNotification::class);
    Notification::assertSentTo($this->delegate, WorkflowNotification::class);
});

it('creates a delegation from the page and audits it', function () {
    $this->actingAs($this->owner)->post(route('delegations.store'), delegationPayload($this))
        ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('status');

    $delegation = ApprovalDelegation::sole();

    expect($delegation->delegator_id)->toBe($this->owner->id)
        ->and($delegation->delegate_id)->toBe($this->delegate->id)
        ->and($delegation->starts_on->toDateString())->toBe('2027-03-16')
        ->and($delegation->reason)->toBe('Cuti tahunan');
});

it('validates the delegation', function (array $overrides, string $field) {
    $this->actingAs($this->owner)->post(route('delegations.store'), delegationPayload($this, $overrides))->assertSessionHasErrors($field);

    expect(ApprovalDelegation::count())->toBe(0);
})->with([
    'ends before start' => [['starts_on' => '2027-03-20', 'ends_on' => '2027-03-18'], 'ends_on'],
    'starts in the past' => [['starts_on' => '2027-03-10'], 'starts_on'],
    'bad date' => [['starts_on' => '16/03/2027'], 'starts_on'],
    'unknown user' => [['delegate_id' => 99999], 'delegate_id'],
    'missing delegate' => [['delegate_id' => ''], 'delegate_id'],
]);

it('refuses a delegation to oneself, to a non-approver, or to an inactive account', function () {
    $this->actingAs($this->owner);

    $this->post(route('delegations.store'), delegationPayload($this, ['delegate_id' => $this->owner->id]))->assertSessionHasErrors('delegate_id');
    $this->post(route('delegations.store'), delegationPayload($this, ['delegate_id' => $this->officer->id]))->assertSessionHasErrors('delegate_id');

    $this->delegate->forceFill(['status' => UserStatus::Inactive])->save();
    $this->post(route('delegations.store'), delegationPayload($this))->assertSessionHasErrors('delegate_id');

    expect(ApprovalDelegation::count())->toBe(0);
});

it('refuses an overlapping delegation to the same person', function () {
    delegation($this->owner, $this->delegate, '2027-03-16', '2027-03-18');

    $this->actingAs($this->owner)->post(route('delegations.store'), delegationPayload($this, ['starts_on' => '2027-03-18', 'ends_on' => '2027-03-25']))
        ->assertSessionHasErrors('starts_on');

    $this->actingAs($this->owner)->post(route('delegations.store'), delegationPayload($this, ['starts_on' => '2027-03-19', 'ends_on' => '2027-03-25']))
        ->assertSessionHasNoErrors();
});

it('allows only approvers to create delegations', function () {
    $this->actingAs($this->officer)->post(route('delegations.store'), delegationPayload($this))->assertForbidden();
    $this->actingAs($this->admin)->post(route('delegations.store'), delegationPayload($this))->assertForbidden();
});

it('lets the delegator or Risk Admin revoke, but nobody else', function () {
    $delegation = delegation($this->owner, $this->delegate);

    $this->actingAs($this->delegate)->delete(route('delegations.revoke', $delegation))->assertForbidden();
    $this->actingAs($this->officer)->delete(route('delegations.revoke', $delegation))->assertForbidden();
    expect($delegation->refresh()->revoked_at)->toBeNull();

    $this->actingAs($this->owner)->delete(route('delegations.revoke', $delegation))->assertRedirect();
    expect($delegation->refresh()->revoked_at)->not->toBeNull()
        ->and($delegation->revoked_by)->toBe($this->owner->id)
        ->and($this->delegate->can('approve', $this->risk))->toBeFalse();

    $other = delegation($this->owner, $this->delegate, '2027-03-22', '2027-03-26');
    $this->actingAs($this->admin)->delete(route('delegations.revoke', $other))->assertRedirect();
    expect($other->refresh()->revoked_by)->toBe($this->admin->id);
});

it('refuses to revoke a delegation that has ended', function () {
    $delegation = delegation($this->owner, $this->delegate, '2027-03-01', '2027-03-05');

    $this->actingAs($this->owner)->delete(route('delegations.revoke', $delegation))->assertForbidden();
});

it('lists own and received delegations, and everything for Risk Admin', function () {
    delegation($this->owner, $this->delegate);
    $stranger = userWithRole(Role::RiskOwner);
    delegation($stranger, $this->admin, attributes: []);

    $count = fn (User $user): int => count($this->actingAs($user)->get(route('delegations.index'))->assertOk()->viewData('page')['props']['delegations']);

    expect($count($this->owner))->toBe(1)
        ->and($count($this->delegate))->toBe(1)
        ->and($count($stranger))->toBe(1)
        ->and($count($this->admin))->toBe(2);
});

it('restricts the delegation page by role', function (Role $role, int $status) {
    $response = $this->actingAs(userWithRole($role))->get(route('delegations.index'))->assertStatus($status);

    if ($status === 200) {
        $response->assertInertia(fn (Assert $page) => $page->component('delegations/index'));
    }
})->with([
    'Risk Owner' => [Role::RiskOwner, 200],
    'Risk Admin' => [Role::RiskAdmin, 200],
    'Risk Officer' => [Role::RiskOfficer, 403],
    'SPI' => [Role::Spi, 403],
    'Direksi' => [Role::Direksi, 403],
]);
