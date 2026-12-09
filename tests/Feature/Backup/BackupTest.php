<?php

declare(strict_types=1);

use App\Domain\Backup\Support\BackupFiles;
use App\Domain\Backup\Support\MysqlClient;
use App\Support\Health\HealthChecker;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

// Klien MySQL diganti agar test tidak butuh mysqldump; yang diuji adalah arsip, retensi, restore, dan kegagalan.
function fakeMysql(bool $failDump = false): object
{
    $fake = new class () extends MysqlClient {
        public bool $failDump = false;

        public ?string $imported = null;

        public function dump(string $target): void
        {
            if ($this->failDump) {
                throw new RuntimeException('mysqldump gagal');
            }

            file_put_contents($target, "-- dump rms\nCREATE TABLE t (id int);\n");
        }

        public function import(string $source): void
        {
            $this->imported = (string) file_get_contents($source);
        }
    };
    $fake->failDump = $failDump;
    app()->instance(MysqlClient::class, $fake);

    return $fake;
}

beforeEach(function () {
    Storage::fake('backups');
    Storage::fake('attachments');
    Storage::fake('branding');
    Storage::fake('avatars');
    config(['rms.backup.password' => null]);
    $this->travelTo(CarbonImmutable::parse('2027-03-23 02:00', config('app.display_timezone')));
});

/** @return list<string> */
function zipEntries(string $name): array
{
    $zip = new ZipArchive();
    $zip->open(Storage::disk('backups')->path($name));
    $entries = array_map(fn (int $i): string => (string) $zip->getNameIndex($i), range(0, $zip->numFiles - 1));
    $zip->close();

    return $entries;
}

it('creates a daily archive with the dump, private files and a manifest (NFR-07)', function () {
    fakeMysql();
    Storage::disk('attachments')->put('risks/1/evidence.pdf', 'pdf');
    Storage::disk('avatars')->put('abc.png', 'png');

    $this->artisan('rms:backup')->expectsOutputToContain('rms-backup-20270323-020000-daily.zip')->assertSuccessful();

    $entries = zipEntries('rms-backup-20270323-020000-daily.zip');
    expect($entries)->toContain('database.sql', 'manifest.json', 'files/attachments/risks/1/evidence.pdf', 'files/avatars/abc.png')
        ->and(BackupFiles::all())->toHaveCount(1);
});

it('adds a weekly copy on the weekly day only', function () {
    fakeMysql();

    $this->artisan('rms:backup')->assertSuccessful();
    expect(array_keys(BackupFiles::all()))->toBe(['rms-backup-20270323-020000-daily.zip']);

    $this->travelTo(CarbonImmutable::parse('2027-03-28 02:00', config('app.display_timezone')));
    $this->artisan('rms:backup')->assertSuccessful();

    expect(array_keys(BackupFiles::all()))->toContain('rms-backup-20270328-020000-daily.zip', 'rms-backup-20270328-020000-weekly.zip');
});

it('prunes dailies after 30 days and weeklies after a year', function () {
    fakeMysql();
    $disk = Storage::disk('backups');
    $now = CarbonImmutable::now(config('app.display_timezone'));
    foreach ([
        BackupFiles::name($now->subDays(29), BackupFiles::DAILY),
        BackupFiles::name($now->subDays(31), BackupFiles::DAILY),
        BackupFiles::name($now->subDays(300), BackupFiles::WEEKLY),
        BackupFiles::name($now->subDays(366), BackupFiles::WEEKLY),
    ] as $name) {
        $disk->put($name, 'x');
    }
    $disk->put('catatan.txt', 'bukan arsip');

    $this->artisan('rms:backup')->assertSuccessful();

    expect(array_keys(BackupFiles::all()))->toHaveCount(3)
        ->and($disk->exists(BackupFiles::name($now->subDays(31), BackupFiles::DAILY)))->toBeFalse()
        ->and($disk->exists(BackupFiles::name($now->subDays(366), BackupFiles::WEEKLY)))->toBeFalse()
        ->and($disk->exists('catatan.txt'))->toBeTrue();
});

it('fails loudly and leaves no partial archive when the dump fails', function () {
    fakeMysql(failDump: true);

    $this->artisan('rms:backup')->expectsOutputToContain('Backup gagal')->assertFailed();

    expect(BackupFiles::all())->toBe([]);
});

it('encrypts the archive when a password is configured', function () {
    fakeMysql();
    config(['rms.backup.password' => 'rahasia-backup-123']);

    $this->artisan('rms:backup')->assertSuccessful();

    $zip = new ZipArchive();
    $zip->open(Storage::disk('backups')->path('rms-backup-20270323-020000-daily.zip'));
    expect($zip->getFromName('database.sql'))->toBeFalse();
    $zip->setPassword('rahasia-backup-123');
    expect($zip->getFromName('database.sql'))->toContain('CREATE TABLE');
});

it('restores the database and replaces the private files', function () {
    $mysql = fakeMysql();
    Storage::disk('attachments')->put('risks/1/evidence.pdf', 'asli');
    $this->artisan('rms:backup')->assertSuccessful();

    Storage::disk('attachments')->put('risks/1/evidence.pdf', 'diubah');
    Storage::disk('attachments')->put('risks/2/baru.pdf', 'tidak ada di backup');

    $this->artisan('rms:restore', ['file' => 'rms-backup-20270323-020000-daily.zip', '--force' => true, '--no-maintenance' => true])->assertSuccessful();

    expect($mysql->imported)->toContain('CREATE TABLE')
        ->and(Storage::disk('attachments')->get('risks/1/evidence.pdf'))->toBe('asli')
        ->and(Storage::disk('attachments')->exists('risks/2/baru.pdf'))->toBeFalse();
});

it('asks for confirmation before restoring and refuses unknown archives', function () {
    fakeMysql();

    $this->artisan('rms:restore', ['file' => 'tidak-ada.zip', '--force' => true])->expectsOutputToContain('tidak ditemukan')->assertFailed();

    $this->artisan('rms:backup')->assertSuccessful();
    $this->artisan('rms:restore', ['file' => 'rms-backup-20270323-020000-daily.zip', '--no-maintenance' => true])
        ->expectsConfirmation('Restore akan MENIMPA seluruh data dan file saat ini dengan isi arsip. Lanjutkan?', 'no')
        ->assertFailed();
});

it('rejects an archive whose database dump was tampered with', function () {
    $mysql = fakeMysql();
    $zipPath = Storage::disk('backups')->path('rms-backup-20270101-020000-daily.zip');
    File::ensureDirectoryExists(dirname($zipPath));
    $zip = new ZipArchive();
    $zip->open($zipPath, ZipArchive::CREATE);
    $zip->addFromString('database.sql', 'DROP DATABASE x;');
    $zip->addFromString('manifest.json', json_encode(['sql_sha256' => hash('sha256', 'asli')]));
    $zip->close();

    $this->artisan('rms:restore', ['file' => 'rms-backup-20270101-020000-daily.zip', '--force' => true, '--no-maintenance' => true])
        ->expectsOutputToContain('Checksum')->assertFailed();

    expect($mysql->imported)->toBeNull();
});

it('rejects archives with unsafe entry paths', function () {
    $mysql = fakeMysql();
    $zipPath = Storage::disk('backups')->path('rms-backup-20270101-020000-daily.zip');
    File::ensureDirectoryExists(dirname($zipPath));
    $zip = new ZipArchive();
    $zip->open($zipPath, ZipArchive::CREATE);
    $zip->addFromString('../../evil.php', '<?php');
    $zip->close();

    $this->artisan('rms:restore', ['file' => 'rms-backup-20270101-020000-daily.zip', '--force' => true, '--no-maintenance' => true])
        ->expectsOutputToContain('tidak aman')->assertFailed();

    expect($mysql->imported)->toBeNull();
});

it('reports the backup age in the health check', function () {
    config(['rms.backup.enabled' => true]);
    HealthChecker::beat();
    fakeMysql();

    expect(app(HealthChecker::class)->run()->checks['backup'])->toBeFalse();

    $this->artisan('rms:backup')->assertSuccessful();
    touch(Storage::disk('backups')->path('rms-backup-20270323-020000-daily.zip'), now()->getTimestamp());
    expect(app(HealthChecker::class)->run()->checks['backup'])->toBeTrue();

    $this->travel(40)->hours();
    expect(app(HealthChecker::class)->run()->checks['backup'])->toBeFalse()
        ->and(app(HealthChecker::class)->run()->status())->toBe('degraded');
});

it('leaves the backup check out when backups are disabled', function () {
    expect(app(HealthChecker::class)->run()->checks)->not->toHaveKey('backup');
});

it('schedules the daily backup', function () {
    config(['rms.backup.enabled' => true]);

    $events = collect(app(Illuminate\Console\Scheduling\Schedule::class)->events())->filter(fn ($e) => str_contains((string) $e->command, 'rms:backup'));

    expect($events)->toHaveCount(1)->and($events->first()->expression)->toBe('0 2 * * *');
});
