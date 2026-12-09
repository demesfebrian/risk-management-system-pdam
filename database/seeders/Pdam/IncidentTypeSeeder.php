<?php

declare(strict_types=1);

namespace Database\Seeders\Pdam;

use App\Domain\Incidents\Models\IncidentType;
use Illuminate\Database\Seeder;

// Jenis kejadian default Perumda Air Minum (FR-LE-03). Jenis yang sudah ada (berdasarkan kode) tidak ditimpa.
class IncidentTypeSeeder extends Seeder
{
    /** @var list<array{code: string, name: string}> */
    private const array TYPES = [
        ['code' => 'PIPA', 'name' => 'Pipa bocor atau pecah'],
        ['code' => 'IPA', 'name' => 'Gangguan instalasi pengolahan air (IPA)'],
        ['code' => 'CEMAR', 'name' => 'Pencemaran air baku'],
        ['code' => 'LISTRIK', 'name' => 'Padam listrik'],
        ['code' => 'POMPA', 'name' => 'Kerusakan pompa atau genset'],
        ['code' => 'KUALITAS', 'name' => 'Kualitas air tidak memenuhi baku mutu'],
        ['code' => 'FRAUD', 'name' => 'Kecurangan (fraud)'],
        ['code' => 'BENCANA', 'name' => 'Bencana alam'],
        ['code' => 'LAIN', 'name' => 'Lainnya'],
    ];

    public function run(): void
    {
        foreach (self::TYPES as $type) {
            IncidentType::query()->firstOrCreate(['code' => $type['code']], ['name' => $type['name'], 'is_active' => true]);
        }
    }
}
