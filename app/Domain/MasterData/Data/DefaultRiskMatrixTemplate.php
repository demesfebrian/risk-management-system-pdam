<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Data;

// Isi awal matriks risiko generik (OSR-05). Semua teks dapat diubah Risk Admin; kriteria
// finansial sengaja dikosongkan karena bergantung pada skala pendapatan tiap PDAM.
final class DefaultRiskMatrixTemplate
{
    /** @var array<int, array{label: string, description: string}> */
    private const array LIKELIHOOD_5 = [
        1 => ['label' => 'Sangat jarang', 'description' => 'Hampir tidak mungkin terjadi; hanya dalam keadaan luar biasa (< 10% dalam setahun).'],
        2 => ['label' => 'Jarang', 'description' => 'Kecil kemungkinan terjadi (10%–30% dalam setahun).'],
        3 => ['label' => 'Kadang-kadang', 'description' => 'Mungkin terjadi sesekali (30%–50% dalam setahun).'],
        4 => ['label' => 'Sering', 'description' => 'Kemungkinan besar terjadi (50%–90% dalam setahun).'],
        5 => ['label' => 'Hampir pasti', 'description' => 'Diperkirakan terjadi pada sebagian besar keadaan (> 90% dalam setahun).'],
    ];

    /** @var array<int, array{label: string, description: string}> */
    private const array IMPACT_5 = [
        1 => ['label' => 'Tidak signifikan', 'description' => 'Tidak berpengaruh pada pelayanan dan sasaran; dapat ditangani dalam kegiatan rutin.'],
        2 => ['label' => 'Minor', 'description' => 'Gangguan pelayanan singkat dan terbatas; sedikit keluhan pelanggan.'],
        3 => ['label' => 'Moderat', 'description' => 'Gangguan pelayanan di sebagian wilayah; keluhan meningkat; sebagian sasaran unit terganggu.'],
        4 => ['label' => 'Signifikan', 'description' => 'Gangguan pelayanan luas atau berkepanjangan; teguran regulator; sasaran perusahaan terganggu.'],
        5 => ['label' => 'Sangat signifikan', 'description' => 'Gangguan pelayanan menyeluruh; sanksi hukum atau korban jiwa; reputasi rusak berat.'],
    ];

    /** @var list<array{name: string, color: string}> */
    private const array LEVELS = [
        ['name' => 'Rendah', 'color' => '#16A34A'],
        ['name' => 'Rendah-Sedang', 'color' => '#84CC16'],
        ['name' => 'Sedang', 'color' => '#EAB308'],
        ['name' => 'Sedang-Tinggi', 'color' => '#F97316'],
        ['name' => 'Tinggi', 'color' => '#DC2626'],
    ];

    /**
     * @return array<int, array{label: string, description: ?string}>
     */
    public static function likelihood(int $size): array
    {
        return self::scale($size, self::LIKELIHOOD_5);
    }

    /**
     * @return array<int, array{label: string, description: ?string}>
     */
    public static function impact(int $size): array
    {
        return self::scale($size, self::IMPACT_5);
    }

    /**
     * Lima level dengan rentang skor dibagi rata dari 1 sampai skor maksimum (FR-MD-04).
     *
     * @return list<array{name: string, min_score: int, max_score: int, color: string}>
     */
    public static function levels(int $maxScore): array
    {
        $count = count(self::LEVELS);
        $levels = [];
        $min = 1;

        foreach (self::LEVELS as $index => $level) {
            $max = (int) round($maxScore * ($index + 1) / $count);
            $levels[] = ['name' => $level['name'], 'min_score' => $min, 'max_score' => $max, 'color' => $level['color']];
            $min = $max + 1;
        }

        return $levels;
    }

    /**
     * @param  array<int, array{label: string, description: string}>  $fiveScale
     * @return array<int, array{label: string, description: ?string}>
     */
    private static function scale(int $size, array $fiveScale): array
    {
        if ($size === 5) {
            return $fiveScale;
        }

        $scale = [];
        for ($value = 1; $value <= $size; $value++) {
            $scale[$value] = ['label' => (string) $value, 'description' => null];
        }

        return $scale;
    }
}
