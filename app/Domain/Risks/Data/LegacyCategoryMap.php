<?php

declare(strict_types=1);

namespace App\Domain\Risks\Data;

// Usulan pemetaan kategori lama ke kategori BPKP. Dicocokkan dengan nama, bukan kode, karena kode dapat diubah
// di Data Master. Kategori akhir tetap ditentukan pemilik risiko menurut penyebab utama.
final class LegacyCategoryMap
{
    /** @var array<string, array{categories: list<string>, area: ?string}> */
    private const array MAP = [
        'air baku dan produksi' => ['categories' => ['OPR'], 'area' => 'Air baku dan produksi'],
        'distribusi' => ['categories' => ['OPR'], 'area' => 'Distribusi'],
        'pelayanan pelanggan' => ['categories' => ['OPR'], 'area' => 'Pelayanan pelanggan'],
        'teknologi informasi' => ['categories' => ['OPR'], 'area' => 'Teknologi informasi'],
        'keuangan' => ['categories' => ['KEU'], 'area' => null],
        'sdm' => ['categories' => ['SDM'], 'area' => null],
        'aset' => ['categories' => ['AST'], 'area' => null],
        'aset dan infrastruktur' => ['categories' => ['AST'], 'area' => null],
        'kecurangan' => ['categories' => ['FRD'], 'area' => null],
        'kepatuhan dan hukum' => ['categories' => ['KPT', 'HKM'], 'area' => null],
        'strategis dan reputasi' => ['categories' => ['STR', 'REP'], 'area' => null],
        'lingkungan dan bencana' => ['categories' => ['OPR', 'K3'], 'area' => null],
    ];

    /**
     * Lebih dari satu kategori berarti harus dipilih orang; kosong berarti kategori lama tidak dikenal.
     *
     * @return array{categories: list<string>, area: ?string}
     */
    public static function for(string $categoryName): array
    {
        $name = preg_replace('/\s+/u', ' ', str_replace('&', ' dan ', mb_strtolower(trim($categoryName)))) ?? '';

        return self::MAP[$name] ?? ['categories' => [], 'area' => null];
    }
}
