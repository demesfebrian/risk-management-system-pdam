<?php

declare(strict_types=1);

use App\Support\Health\HealthChecker;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('reports');
    Storage::fake('attachments');
    $this->travelTo(CarbonImmutable::parse('2027-03-22 02:00', 'UTC'));
});

it('reports ok when every component works (NFR-12)', function () {
    HealthChecker::beat();

    $this->getJson(route('health'))->assertOk()->assertExactJson([
        'status' => 'ok',
        'checks' => ['database' => 'ok', 'cache' => 'ok', 'storage' => 'ok', 'queue' => 'ok', 'scheduler' => 'ok'],
    ]);
});

it('needs no login and does not start a session', function () {
    HealthChecker::beat();

    $response = $this->get(route('health'))->assertOk();

    expect($response->headers->getCookies())->toBe([])
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('is degraded, not down, when the scheduler has not beaten recently', function () {
    $this->getJson(route('health'))->assertOk()->assertJsonPath('status', 'degraded')->assertJsonPath('checks.scheduler', 'fail');

    HealthChecker::beat();
    $this->travelTo(now()->addMinutes(6));

    $this->getJson(route('health'))->assertOk()->assertJsonPath('checks.scheduler', 'fail');
});

it('is degraded when jobs have been waiting too long in the queue', function () {
    config(['queue.default' => 'database']);
    HealthChecker::beat();
    DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'reserved_at' => null, 'available_at' => now()->subMinutes(30)->getTimestamp(), 'created_at' => now()->subMinutes(30)->getTimestamp()]);

    $this->getJson(route('health'))->assertOk()->assertJsonPath('status', 'degraded')->assertJsonPath('checks.queue', 'fail');

    DB::table('jobs')->truncate();
    DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'reserved_at' => null, 'available_at' => now()->subMinutes(2)->getTimestamp(), 'created_at' => now()->subMinutes(2)->getTimestamp()]);

    $this->getJson(route('health'))->assertJsonPath('checks.queue', 'ok');
});

it('is down with 503 when a critical component fails, without leaking details', function () {
    HealthChecker::beat();
    config(['rms.reports.disk' => 'missing-disk']);

    $response = $this->getJson(route('health'))->assertStatus(503)->assertJsonPath('status', 'down')->assertJsonPath('checks.storage', 'fail');

    expect($response->getContent())->not->toContain('missing-disk');
});

it('prints the same result from the console command', function () {
    HealthChecker::beat();

    $this->artisan('rms:health')->expectsOutputToContain('Status: ok')->assertSuccessful();

    config(['rms.reports.disk' => 'missing-disk']);
    $this->artisan('rms:health')->expectsOutputToContain('Status: down')->assertFailed();
});

it('registers a scheduler heartbeat every minute', function () {
    $event = collect(app(Schedule::class)->events())->first(fn ($event) => $event->description === 'rms-heartbeat');

    expect($event)->not->toBeNull()->and($event->expression)->toBe('* * * * *');
});
