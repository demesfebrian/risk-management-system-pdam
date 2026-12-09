<?php

declare(strict_types=1);

namespace App\Domain\Backup\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

// Penamaan arsip memuat tanggal dan jenisnya, sehingga retensi dibaca dari nama file, bukan dari waktu ubah file.
final class BackupFiles
{
    public const string DAILY = 'daily';
    public const string WEEKLY = 'weekly';

    private const string PATTERN = '/^rms-backup-(\d{8})-(\d{6})-(daily|weekly)\.zip$/';

    public static function name(CarbonImmutable $at, string $kind): string
    {
        return 'rms-backup-'.$at->format('Ymd-His').'-'.$kind.'.zip';
    }

    /**
     * @return array{at: CarbonImmutable, kind: string}|null
     */
    public static function parse(string $name): ?array
    {
        if (preg_match(self::PATTERN, $name, $match) !== 1) {
            return null;
        }

        $at = CarbonImmutable::createFromFormat('Ymd His', $match[1].' '.$match[2], (string) config('app.display_timezone'));

        return $at === null ? null : ['at' => $at, 'kind' => $match[3]];
    }

    /**
     * @return array<string, array{at: CarbonImmutable, kind: string}> nama file ke metadata, terbaru lebih dulu
     */
    public static function all(): array
    {
        $found = [];

        foreach (Storage::disk((string) config('rms.backup.disk'))->files() as $file) {
            $meta = self::parse($file);

            if ($meta !== null) {
                $found[$file] = $meta;
            }
        }

        uasort($found, fn (array $a, array $b): int => $b['at'] <=> $a['at']);

        return $found;
    }
}
