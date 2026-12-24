<?php

declare(strict_types=1);

namespace App\Domain\Reports\Data;

use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\RiskCategory;
use Carbon\CarbonImmutable;

final readonly class ReportFilters
{
    public function __construct(
        public ?int $periodId = null,
        public ?int $unitId = null,
        public ?int $categoryId = null,
        public ?CarbonImmutable $from = null,
        public ?CarbonImmutable $to = null,
        public ?int $processAreaId = null,
    ) {
    }

    /**
     * @param  array<string, int|string|null>  $data
     */
    public static function fromArray(array $data): self
    {
        $int = fn (string $key): ?int => isset($data[$key]) && $data[$key] !== '' ? (int) $data[$key] : null;
        $date = fn (string $key): ?CarbonImmutable => isset($data[$key]) && $data[$key] !== '' ? CarbonImmutable::parse((string) $data[$key]) : null;

        return new self($int('period_id'), $int('unit_id'), $int('category_id'), $date('from'), $date('to'), $int('process_area_id'));
    }

    /**
     * @return array{period_id: ?int, unit_id: ?int, category_id: ?int, from: ?string, to: ?string, process_area_id: ?int}
     */
    public function toArray(): array
    {
        return [
            'period_id' => $this->periodId,
            'unit_id' => $this->unitId,
            'category_id' => $this->categoryId,
            'from' => $this->from?->toDateString(),
            'to' => $this->to?->toDateString(),
            'process_area_id' => $this->processAreaId,
        ];
    }

    /**
     * @return list<int>|null
     */
    public function unitIds(): ?array
    {
        return $this->unitId !== null ? OrgUnit::withDescendantIds([$this->unitId]) : null;
    }

    // Kategori level 1 mencakup sub-kategorinya, sama seperti filter di dashboard.
    /**
     * @return list<int>|null
     */
    public function categoryIds(): ?array
    {
        if ($this->categoryId === null) {
            return null;
        }

        return RiskCategory::query()
            ->whereKey($this->categoryId)
            ->orWhere('parent_id', $this->categoryId)
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    public function toDashboardFilters(): DashboardFilters
    {
        return new DashboardFilters($this->periodId, $this->unitId, $this->categoryId, $this->processAreaId);
    }
}
