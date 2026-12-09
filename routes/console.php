<?php

declare(strict_types=1);

use App\Domain\Reports\Models\GeneratedReport;
use App\Support\Health\HealthChecker;
use Illuminate\Support\Facades\Schedule;

// Jadwal tugas (pengingat mitigasi, KRI, eskalasi) didaftarkan di sini per modul.
// Pengingat dikirim pagi hari menurut zona waktu tampilan, sebelum jam kerja dimulai.
Schedule::command('rms:send-reminders')
    ->dailyAt('06:40')
    ->timezone((string) config('app.display_timezone'))
    ->withoutOverlapping()
    ->onOneServer();

// NFR-12: detak yang dibaca pemeriksaan kesehatan untuk memastikan scheduler benar-benar berjalan.
Schedule::call(fn () => HealthChecker::beat())->name('rms-heartbeat')->everyMinute();

// FR-RP-07: laporan terjadwal diminta setelah pengingat, lalu dikirim saat queue worker selesai membuatnya.
Schedule::command('rms:send-scheduled-reports')
    ->dailyAt('06:50')
    ->timezone((string) config('app.display_timezone'))
    ->withoutOverlapping()
    ->onOneServer();

// NFR-07: backup harian di luar jam kerja; salinan mingguan dibuat dari arsip yang sama.
Schedule::command('rms:backup')
    ->dailyAt((string) config('rms.backup.time'))
    ->timezone((string) config('app.display_timezone'))
    ->withoutOverlapping()
    ->onOneServer()
    ->when(fn (): bool => (bool) config('rms.backup.enabled'));

// FR-RP-05: file laporan dihapus setelah masa simpan (config rms.reports.retention_days).
Schedule::command('model:prune', ['--model' => [GeneratedReport::class]])
    ->dailyAt('02:15')
    ->timezone((string) config('app.display_timezone'))
    ->withoutOverlapping()
    ->onOneServer();
