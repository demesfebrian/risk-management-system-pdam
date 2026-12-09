<?php

declare(strict_types=1);

namespace App\Support\Health;

use App\Domain\Backup\Support\BackupFiles;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

// NFR-12: pemeriksaan kesehatan untuk endpoint /health dan perintah rms:health. Pesan galat sengaja tidak dikembalikan
// agar endpoint publik tidak membocorkan detail konfigurasi.
class HealthChecker
{
    public const string HEARTBEAT_KEY = 'rms.scheduler.heartbeat';

    public function run(): HealthReport
    {
        $checks = [
            'database' => $this->guard(fn (): bool => DB::select('select 1') !== []),
            'cache' => $this->guard($this->cache(...)),
            'storage' => $this->guard($this->storage(...)),
            'queue' => $this->guard($this->queue(...)),
            'scheduler' => $this->guard($this->scheduler(...)),
        ];

        if (config('rms.backup.enabled')) {
            $checks['backup'] = $this->guard($this->backup(...));
        }

        return new HealthReport($checks);
    }

    public static function beat(): void
    {
        Cache::put(self::HEARTBEAT_KEY, CarbonImmutable::now()->getTimestamp(), now()->addDay());
    }

    /**
     * @param  callable(): bool  $check
     */
    private function guard(callable $check): bool
    {
        try {
            return $check();
        } catch (Throwable) {
            return false;
        }
    }

    private function cache(): bool
    {
        $key = 'rms.health.'.Str::random(8);
        Cache::put($key, 'ok', 10);
        $ok = Cache::get($key) === 'ok';
        Cache::forget($key);

        return $ok;
    }

    private function storage(): bool
    {
        foreach (['local', (string) config('rms.reports.disk'), (string) config('rms.attachments.disk')] as $name) {
            $disk = Storage::disk($name);
            $path = '.health-'.Str::random(8);

            if (! $disk->put($path, 'ok') || $disk->get($path) !== 'ok') {
                return false;
            }

            $disk->delete($path);
        }

        return true;
    }

    // Hanya driver database yang dapat diperiksa tanpa klien tambahan; driver lain dianggap sehat.
    private function queue(): bool
    {
        if (config('queue.default') !== 'database') {
            return true;
        }

        $oldest = DB::table((string) config('queue.connections.database.table', 'jobs'))->min('available_at');

        return $oldest === null
            || (int) $oldest >= CarbonImmutable::now()->subMinutes((int) config('rms.health.queue_max_age_minutes'))->getTimestamp();
    }

    // NFR-07: backup terbaru tidak boleh lebih tua dari batas jam yang diizinkan.
    private function backup(): bool
    {
        $latest = array_key_first(BackupFiles::all());

        return $latest !== null
            && Storage::disk((string) config('rms.backup.disk'))->lastModified($latest) >= CarbonImmutable::now()->subHours((int) config('rms.backup.max_age_hours'))->getTimestamp();
    }

    private function scheduler(): bool
    {
        $beat = Cache::get(self::HEARTBEAT_KEY);

        return is_int($beat)
            && $beat >= CarbonImmutable::now()->subMinutes((int) config('rms.health.scheduler_max_age_minutes'))->getTimestamp();
    }
}
