<?php

declare(strict_types=1);

namespace App\Support\Health;

// Basis data, cache, dan penyimpanan wajib hidup (down bila gagal); queue dan scheduler hanya menurunkan status ke degraded
// karena aplikasi tetap melayani halaman.
final readonly class HealthReport
{
    public const array CRITICAL = ['database', 'cache', 'storage'];

    /**
     * @param  array<string, bool>  $checks
     */
    public function __construct(public array $checks)
    {
    }

    public function status(): string
    {
        $failed = array_keys(array_filter($this->checks, fn (bool $ok): bool => ! $ok));

        return match (true) {
            array_intersect($failed, self::CRITICAL) !== [] => 'down',
            $failed !== [] => 'degraded',
            default => 'ok',
        };
    }

    public function httpStatus(): int
    {
        return $this->status() === 'down' ? 503 : 200;
    }

    /**
     * @return array{status: string, checks: array<string, string>}
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status(),
            'checks' => array_map(fn (bool $ok): string => $ok ? 'ok' : 'fail', $this->checks),
        ];
    }
}
