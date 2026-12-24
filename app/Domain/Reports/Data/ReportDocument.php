<?php

declare(strict_types=1);

namespace App\Domain\Reports\Data;

use App\Domain\Reports\Enums\ReportType;

final readonly class ReportDocument
{
    /**
     * @param  list<array{label: string, value: string}>  $meta
     * @param  list<ReportSection>  $sections
     * @param  list<string>  $signatures  kolom tanda tangan untuk laporan yang mengikuti formulir Buku Pedoman
     */
    public function __construct(
        public ?ReportType $type,
        public string $title,
        public array $meta,
        public array $sections,
        public array $signatures = [],
        public ?string $banner = null,
        // Laporan bulanan dibatasi dua halaman, sehingga tabelnya mengalir tanpa menyisakan ruang kosong.
        public bool $flowing = false,
    ) {
    }
}
