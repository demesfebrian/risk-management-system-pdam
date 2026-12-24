<?php

declare(strict_types=1);

namespace App\Http\Requests\Reports;

use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Enums\ReportFormat;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Models\GeneratedReport;
use App\Domain\Reports\Support\ReportOptions;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-RP-05: filter laporan standar; periode atau rentang tanggal wajib sesuai jenis laporan.
class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', GeneratedReport::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = ReportType::tryFrom($this->string('type')->toString());

        return [
            'type' => ['required', Rule::enum(ReportType::class)],
            'format' => ['required', Rule::enum(ReportFormat::class)],
            'period' => [Rule::requiredIf($type?->usesPeriod() ?? false), 'nullable', Rule::exists('risk_periods', 'id')],
            'unit' => ['nullable', Rule::in(array_map(fn (array $row): string => (string) $row['unit']->id, ReportOptions::units($this->actor())))],
            'category' => ['nullable', Rule::exists('risk_categories', 'id')->whereNull('parent_id')],
            'process_area' => ['nullable', Rule::exists('process_areas', 'id')],
            'from' => [Rule::requiredIf($type?->usesDateRange() ?? false), 'nullable', 'date_format:Y-m-d'],
            'to' => [Rule::requiredIf($type?->usesDateRange() ?? false), 'nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => __('reports.fields.type'),
            'format' => __('reports.fields.format'),
            'period' => __('reports.fields.period'),
            'unit' => __('reports.fields.unit'),
            'category' => __('reports.fields.category'),
            'process_area' => __('reports.fields.process_area'),
            'from' => __('reports.fields.from'),
            'to' => __('reports.fields.to'),
        ];
    }

    public function reportType(): ReportType
    {
        return ReportType::from($this->string('type')->toString());
    }

    public function reportFormat(): ReportFormat
    {
        return ReportFormat::from($this->string('format')->toString());
    }

    public function filters(): ReportFilters
    {
        $type = $this->reportType();
        $unit = $this->string('unit')->toString();
        $category = $this->string('category')->toString();
        $processArea = $this->string('process_area')->toString();

        return new ReportFilters(
            periodId: $type->usesPeriod() ? $this->integer('period') : null,
            unitId: $unit !== '' ? (int) $unit : null,
            categoryId: $category !== '' ? (int) $category : null,
            from: $type->usesDateRange() ? CarbonImmutable::parse($this->string('from')->toString()) : null,
            to: $type->usesDateRange() ? CarbonImmutable::parse($this->string('to')->toString()) : null,
            processAreaId: $processArea !== '' ? (int) $processArea : null,
        );
    }

    public function actor(): User
    {
        $user = $this->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
