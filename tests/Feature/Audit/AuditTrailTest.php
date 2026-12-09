<?php

declare(strict_types=1);

use App\Domain\Audit\Actions\RecordSecurityEventAction;
use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Audit\Enums\SecurityEvent;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\MasterData\Actions\ActivateRiskMatrixAction;
use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Actions\DeleteRiskMatrixAction;
use App\Domain\MasterData\Actions\UpdateOrgUnitAction;
use App\Domain\MasterData\Enums\OrgUnitLevel;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\Users\Actions\ChangePasswordAction;
use App\Domain\Users\Actions\UpdateUserAction;
use App\Domain\Users\Enums\Role;
use Inertia\Testing\AssertableInertia as Assert;

it('restricts the audit trail to SPI', function (Role $role, int $status) {
    $this->actingAs(userWithRole($role))->get(route('audit.index'))->assertStatus($status);
})->with([
    'SPI' => [Role::Spi, 200],
    'Super Admin' => [Role::SuperAdmin, 403],
    'Risk Admin' => [Role::RiskAdmin, 403],
    'Risk Owner' => [Role::RiskOwner, 403],
    'Risk Officer' => [Role::RiskOfficer, 403],
    'Direksi' => [Role::Direksi, 403],
    'Dewan Pengawas' => [Role::DewanPengawas, 403],
]);

it('records who created a record, from which IP, with the new values (FR-AT-01)', function () {
    $admin = userWithRole(Role::RiskAdmin);

    $this->actingAs($admin)->withHeaders(['User-Agent' => 'Pengujian'])
        ->post(route('master-data.categories.store'), ['code' => 'OPS', 'name' => 'Operasional', 'appetite' => '8', 'is_active' => true])
        ->assertSessionHasNoErrors();

    $category = RiskCategory::where('code', 'OPS')->sole();
    $log = AuditLog::where('auditable_type', 'risk_category')->where('auditable_id', $category->id)->sole();

    expect($log->event)->toBe(AuditEvent::Created)
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->username)->toBe($admin->username)
        ->and($log->auditable_label)->toBe('Operasional')
        ->and($log->ip_address)->not->toBeNull()
        ->and($log->old_values)->toBeNull()
        ->and($log->new_values)->toMatchArray(['code' => 'OPS', 'name' => 'Operasional', 'appetite' => 8])
        ->and($log->new_values)->not->toHaveKeys(['id', 'created_at', 'updated_at']);
});

it('records only changed fields with old and new values on update (FR-AT-01)', function () {
    $this->actingAs(userWithRole(Role::RiskAdmin));
    $unit = OrgUnit::factory()->create(['code' => 'DST', 'name' => 'Bagian Distribusi', 'level' => OrgUnitLevel::Bagian]);

    app(UpdateOrgUnitAction::class)->execute($unit, 'DST', 'Bagian Distribusi dan NRW', OrgUnitLevel::Bagian, null, true);

    $log = AuditLog::where('auditable_type', 'org_unit')->where('event', AuditEvent::Updated)->sole();
    expect($log->old_values)->toBe(['name' => 'Bagian Distribusi'])
        ->and($log->new_values)->toBe(['name' => 'Bagian Distribusi dan NRW']);
});

it('records the old values on delete (FR-AT-01)', function () {
    $this->actingAs(userWithRole(Role::RiskAdmin));
    $category = RiskCategory::factory()->create(['code' => 'TMP', 'name' => 'Sementara']);

    $category->delete();

    $log = AuditLog::where('auditable_type', 'risk_category')->where('event', AuditEvent::Deleted)->sole();
    expect($log->old_values)->toMatchArray(['code' => 'TMP', 'name' => 'Sementara'])
        ->and($log->new_values)->toBeNull();
});

it('records changes made through bulk matrix operations', function () {
    $this->actingAs(userWithRole(Role::RiskAdmin));
    $first = app(CreateRiskMatrixAction::class)->execute('Matriks A', 5, 5, activate: true);
    $second = app(CreateRiskMatrixAction::class)->execute('Matriks B', 4, 4);

    app(ActivateRiskMatrixAction::class)->execute($second);
    $deactivation = AuditLog::where('auditable_type', 'risk_matrix')->where('auditable_id', $first->id)
        ->where('event', AuditEvent::Updated)->latest('id')->firstOrFail();
    expect($deactivation->old_values)->toBe(['is_active' => true])
        ->and($deactivation->new_values)->toBe(['is_active' => false]);

    app(DeleteRiskMatrixAction::class)->execute($first->refresh());
    expect(AuditLog::where('auditable_type', 'risk_level')->where('event', AuditEvent::Deleted)->count())->toBe(5)
        ->and(AuditLog::where('auditable_type', 'risk_matrix_scale')->where('event', AuditEvent::Deleted)->count())->toBe(10)
        ->and(RiskMatrix::find($first->id))->toBeNull();
});

it('never records password hashes and records role and unit changes', function () {
    $user = userWithRole(Role::RiskOfficer);
    $unit = OrgUnit::factory()->create(['code' => 'IPA1']);
    $this->actingAs(userWithRole(Role::SuperAdmin));

    app(UpdateUserAction::class)->execute($user, $user->name, $user->username, $user->email, [Role::RiskOwner], [$unit->id]);
    app(ChangePasswordAction::class)->execute($user, 'password-baru-yang-panjang');

    $logs = AuditLog::where('auditable_type', 'user')->where('auditable_id', $user->id)->get();
    $assignment = $logs->first(fn (AuditLog $log) => isset($log->new_values['roles']));

    expect($logs->every(fn (AuditLog $log) => ! array_key_exists('password', $log->new_values ?? [])
        && ! array_key_exists('password', $log->old_values ?? [])))->toBeTrue()
        ->and($assignment->old_values)->toMatchArray(['roles' => [Role::RiskOfficer->value]])
        ->and($assignment->new_values)->toMatchArray(['roles' => [Role::RiskOwner->value], 'org_units' => ['IPA1']]);
});

it('keeps audit logs append-only (FR-AT-03)', function () {
    $this->actingAs(userWithRole(Role::RiskAdmin));
    RiskCategory::factory()->create();
    $log = AuditLog::firstOrFail();

    expect(fn () => $log->update(['username' => 'diubah']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class);
});

/**
 * @param  array<string, string>  $query
 * @return list<string>
 */
function auditLabels(object $test, array $query = []): array
{
    $labels = [];
    $test->actingAs(userWithRole(Role::Spi))->get(route('audit.index', $query))
        ->assertInertia(function (Assert $page) use (&$labels) {
            $page->component('audit/index');
            $labels = array_column($page->toArray()['props']['logs']['data'], 'label');
        });

    return $labels;
}

it('lists and filters data changes for SPI', function () {
    $this->actingAs(userWithRole(Role::RiskAdmin));
    RiskCategory::factory()->create(['name' => 'Kategori Uji']);
    OrgUnit::factory()->create(['name' => 'Unit Uji']);

    expect(auditLabels($this))->toContain('Kategori Uji', 'Unit Uji')
        ->and(auditLabels($this, ['entity' => 'org_unit']))->toContain('Unit Uji')->not->toContain('Kategori Uji')
        ->and(auditLabels($this, ['search' => 'Kategori']))->toContain('Kategori Uji')->not->toContain('Unit Uji');
});

it('shows the detail of a change', function () {
    $this->actingAs(userWithRole(Role::RiskAdmin));
    $unit = OrgUnit::factory()->create(['name' => 'Nama Lama']);
    $unit->update(['name' => 'Nama Baru']);
    $log = AuditLog::where('event', AuditEvent::Updated)->sole();

    $spi = userWithRole(Role::Spi);
    $this->actingAs($spi)->get(route('audit.index'))
        ->assertInertia(fn (Assert $page) => $page->missing('detail'));

    $this->actingAs($spi)->get(route('audit.index', ['detail' => $log->id]), [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) \Inertia\Inertia::getVersion(),
        'X-Inertia-Partial-Component' => 'audit/index',
        'X-Inertia-Partial-Data' => 'detail',
    ])->assertOk()->assertJsonPath('props.detail.changes', [['field' => 'name', 'old' => 'Nama Lama', 'new' => 'Nama Baru']]);
});

it('lists security activity in its own tab (FR-AT-02)', function () {
    $user = userWithRole(Role::RiskOfficer, ['username' => 'petugas.uji']);
    app(RecordSecurityEventAction::class)->execute(SecurityEvent::LoginFailed, user: $user);

    $this->actingAs(userWithRole(Role::Spi))->get(route('audit.index', ['tab' => 'security']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.tab', 'security')
            ->where('logs.data.0.user', 'petugas.uji')
            ->where('logs.data.0.event.label', SecurityEvent::LoginFailed->label()));
});

it('filters by date in the display time zone', function () {
    config(['app.display_timezone' => 'Asia/Jakarta']);
    $this->actingAs(userWithRole(Role::RiskAdmin));

    $this->travelTo(now()->setTimezone('UTC')->setDate(2027, 3, 9)->setTime(18, 0));
    RiskCategory::factory()->create(['name' => 'Tercatat Tanggal Sepuluh']);
    $this->travelBack();

    expect(auditLabels($this, ['from' => '2027-03-10', 'to' => '2027-03-10']))->toContain('Tercatat Tanggal Sepuluh')
        ->and(auditLabels($this, ['from' => '2027-03-09', 'to' => '2027-03-09']))->not->toContain('Tercatat Tanggal Sepuluh');
});
