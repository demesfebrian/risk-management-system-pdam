<?php

declare(strict_types=1);

use App\Domain\MasterData\Actions\CloseRiskPeriodAction;
use App\Domain\MasterData\Actions\CreateRiskPeriodAction;
use App\Domain\MasterData\Actions\DeleteRiskPeriodAction;
use App\Domain\MasterData\Actions\ReopenRiskPeriodAction;
use App\Domain\MasterData\Actions\UpdateRiskPeriodAction;
use App\Domain\MasterData\Data\RiskPeriodData;
use App\Domain\MasterData\Enums\PeriodLogAction;
use App\Domain\MasterData\Enums\PeriodStatus;
use App\Domain\MasterData\Enums\PeriodType;
use App\Domain\MasterData\Exceptions\PeriodClosedException;
use App\Domain\MasterData\Exceptions\PeriodOverlapException;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\MasterData\Models\RiskPeriodLog;
use App\Domain\Users\Enums\Role;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

function periodData(string $name, PeriodType $type, string $start, ?string $end = null): RiskPeriodData
{
    $startDate = CarbonImmutable::parse($start);

    return new RiskPeriodData($name, $type, $startDate, $end !== null ? CarbonImmutable::parse($end) : $type->endDateFrom($startDate));
}

it('restricts access to the period page by role', function (Role $role, int $status) {
    $response = $this->actingAs(userWithRole($role))->get(route('master-data.periods'))->assertStatus($status);

    if ($status === 200) {
        $response->assertInertia(fn (Assert $page) => $page->component('master-data/periods')->has('options.types', 3));
    }
})->with([
    'Risk Admin' => [Role::RiskAdmin, 200],
    'SPI (read-only)' => [Role::Spi, 200],
    'Super Admin' => [Role::SuperAdmin, 403],
    'Risk Owner' => [Role::RiskOwner, 403],
    'Risk Officer' => [Role::RiskOfficer, 403],
    'Direksi' => [Role::Direksi, 403],
    'Dewan Pengawas' => [Role::DewanPengawas, 403],
]);

it('lets only Risk Admin manage, close and reopen periods', function () {
    $spi = userWithRole(Role::Spi);
    $open = RiskPeriod::factory()->create();
    $closed = RiskPeriod::factory()->closed()->create();

    expect($spi->can('create', RiskPeriod::class))->toBeFalse()
        ->and($spi->can('update', $open))->toBeFalse()
        ->and($spi->can('close', $open))->toBeFalse()
        ->and($spi->can('reopen', $closed))->toBeFalse()
        ->and($spi->can('delete', $open))->toBeFalse();

    $this->actingAs($spi)->post(route('master-data.periods.close', $open))->assertForbidden();
    $this->actingAs($spi)->post(route('master-data.periods.reopen', $closed), ['reason' => 'Alasan yang cukup panjang'])->assertForbidden();
    $this->actingAs($spi)->get(route('master-data.periods'))
        ->assertInertia(fn (Assert $page) => $page->where('can.create', false)->where('periods.data.0.can.close', false));
});

it('computes the suggested end date from the type and start date', function (PeriodType $type, string $start, string $end) {
    expect($type->endDateFrom(CarbonImmutable::parse($start))->toDateString())->toBe($end);
})->with([
    'monthly' => [PeriodType::Monthly, '2027-02-01', '2027-02-28'],
    'monthly from the 31st' => [PeriodType::Monthly, '2027-01-31', '2027-02-27'],
    'quarterly' => [PeriodType::Quarterly, '2027-04-01', '2027-06-30'],
    'annual' => [PeriodType::Annual, '2027-01-01', '2027-12-31'],
]);

it('sends month names for the client-side name suggestion', function () {
    app()->setLocale('id');

    $this->actingAs(userWithRole(Role::RiskAdmin))->get(route('master-data.periods'))
        ->assertInertia(fn (Assert $page) => $page->has('monthNames', 12)->where('monthNames.1', 'Februari'));
});

it('creates a period (FR-MD-07)', function () {
    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->post(route('master-data.periods.store'), ['name' => 'Triwulan I 2027', 'type' => 'quarterly', 'start_date' => '2027-01-01', 'end_date' => '2027-03-31'])
        ->assertSessionHasNoErrors();

    $period = RiskPeriod::sole();
    expect($period->type)->toBe(PeriodType::Quarterly)
        ->and($period->status)->toBe(PeriodStatus::Open)
        ->and($period->start_date->toDateString())->toBe('2027-01-01')
        ->and($period->end_date->toDateString())->toBe('2027-03-31');
});

it('rejects an end date before the start date', function () {
    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->post(route('master-data.periods.store'), ['name' => 'Salah', 'type' => 'monthly', 'start_date' => '2027-03-01', 'end_date' => '2027-02-01'])
        ->assertSessionHasErrors('end_date');
});

it('rejects overlapping periods of the same type but allows other types', function () {
    app(CreateRiskPeriodAction::class)->execute(periodData('Triwulan I 2027', PeriodType::Quarterly, '2027-01-01'));

    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->post(route('master-data.periods.store'), ['name' => 'Tumpang tindih', 'type' => 'quarterly', 'start_date' => '2027-03-01', 'end_date' => '2027-05-31'])
        ->assertSessionHasErrors('start_date');

    expect(fn () => app(CreateRiskPeriodAction::class)->execute(periodData('X', PeriodType::Quarterly, '2027-02-01')))
        ->toThrow(PeriodOverlapException::class);

    app(CreateRiskPeriodAction::class)->execute(periodData('Februari 2027', PeriodType::Monthly, '2027-02-01'));
    expect(RiskPeriod::count())->toBe(2);
});

it('closes a period and records who closed it (BR-05)', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $period = RiskPeriod::factory()->create();

    $this->actingAs($admin)
        ->post(route('master-data.periods.close', $period), ['note' => 'Penilaian triwulan selesai.'])
        ->assertSessionHasNoErrors();

    $period->refresh();
    $log = $period->logs()->sole();
    expect($period->status)->toBe(PeriodStatus::Closed)
        ->and($period->closed_by)->toBe($admin->id)
        ->and($period->closed_at)->not->toBeNull()
        ->and($log->action)->toBe(PeriodLogAction::Closed)
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->reason)->toBe('Penilaian triwulan selesai.');
});

it('locks a closed period against edits and deletion (BR-05)', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $period = RiskPeriod::factory()->closed()->create();

    expect($admin->can('update', $period))->toBeFalse()
        ->and($admin->can('delete', $period))->toBeFalse()
        ->and(fn () => $period->ensureOpen())->toThrow(PeriodClosedException::class)
        ->and(fn () => app(UpdateRiskPeriodAction::class)->execute($period, periodData('Baru', PeriodType::Monthly, '2030-01-01')))
        ->toThrow(PeriodClosedException::class)
        ->and(fn () => app(DeleteRiskPeriodAction::class)->execute($period))->toThrow(PeriodClosedException::class);

    $this->actingAs($admin)
        ->put(route('master-data.periods.update', $period), ['name' => 'Baru', 'type' => 'monthly', 'start_date' => '2030-01-01', 'end_date' => '2030-01-31'])
        ->assertForbidden();
    $this->actingAs($admin)->delete(route('master-data.periods.destroy', $period))->assertForbidden();
});

it('requires a reason to reopen a closed period (BR-05)', function () {
    $period = RiskPeriod::factory()->closed()->create();

    $admin = userWithRole(Role::RiskAdmin);
    $this->actingAs($admin)->post(route('master-data.periods.reopen', $period), ['reason' => ''])->assertSessionHasErrors('reason');
    $this->actingAs($admin)->post(route('master-data.periods.reopen', $period), ['reason' => 'singkat'])->assertSessionHasErrors('reason');

    expect($period->refresh()->isClosed())->toBeTrue()
        ->and(fn () => app(ReopenRiskPeriodAction::class)->execute($period, userWithRole(Role::RiskAdmin), '   '))
        ->toThrow(InvalidArgumentException::class);
});

it('reopens a closed period and records the reason (BR-05)', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $period = RiskPeriod::factory()->create();
    app(CloseRiskPeriodAction::class)->execute($period, $admin);

    $this->actingAs($admin)
        ->post(route('master-data.periods.reopen', $period), ['reason' => 'Koreksi nilai dampak dari unit distribusi.'])
        ->assertSessionHasNoErrors();

    $period->refresh();
    $latest = $period->logs()->first();
    expect($period->status)->toBe(PeriodStatus::Open)
        ->and($period->closed_at)->toBeNull()
        ->and($period->logs()->count())->toBe(2)
        ->and($latest->action)->toBe(PeriodLogAction::Reopened)
        ->and($latest->reason)->toBe('Koreksi nilai dampak dari unit distribusi.')
        ->and($latest->user_id)->toBe($admin->id);
});

it('keeps period logs append-only', function () {
    $period = RiskPeriod::factory()->create();
    app(CloseRiskPeriodAction::class)->execute($period, userWithRole(Role::RiskAdmin), 'Catatan');
    $log = RiskPeriodLog::sole();

    expect(fn () => $log->update(['reason' => 'Diubah']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class);
});

it('cannot close an already closed period or reopen an open one', function () {
    $admin = userWithRole(Role::RiskAdmin);

    expect(fn () => app(CloseRiskPeriodAction::class)->execute(RiskPeriod::factory()->closed()->create(), $admin))
        ->toThrow(PeriodClosedException::class)
        ->and(fn () => app(ReopenRiskPeriodAction::class)->execute(RiskPeriod::factory()->create(), $admin, 'Alasan yang cukup panjang'))
        ->toThrow(LogicException::class);
});

it('deletes only periods that were never closed', function () {
    $admin = userWithRole(Role::RiskAdmin);
    $fresh = RiskPeriod::factory()->create();
    $reopened = RiskPeriod::factory()->create();
    app(CloseRiskPeriodAction::class)->execute($reopened, $admin);
    app(ReopenRiskPeriodAction::class)->execute($reopened->refresh(), $admin, 'Koreksi data unit');

    expect($admin->can('delete', $reopened))->toBeFalse();

    $this->actingAs($admin)->delete(route('master-data.periods.destroy', $reopened))->assertForbidden();
    $this->actingAs($admin)->delete(route('master-data.periods.destroy', $fresh))->assertSessionMissing('error');
    expect(RiskPeriod::find($fresh->id))->toBeNull();
});

it('updates an open period', function () {
    $period = RiskPeriod::factory()->create(['name' => 'Lama']);

    $this->actingAs(userWithRole(Role::RiskAdmin))
        ->put(route('master-data.periods.update', $period), [
            'name' => 'Baru',
            'type' => $period->type->value,
            'start_date' => $period->start_date->toDateString(),
            'end_date' => $period->end_date->toDateString(),
        ])
        ->assertSessionHasNoErrors();

    expect($period->refresh()->name)->toBe('Baru');
});
