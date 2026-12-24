<?php

declare(strict_types=1);

namespace App\Http\Requests\MasterData;

use App\Domain\MasterData\Models\AppSetting;
use App\Domain\Reports\Support\TeamReportSchedule;
use App\Domain\Treatments\Support\OpinionGivers;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-RT-08: anggota Tim MR yang memberi pendapat atas risiko unit Ketua Tim MR; FR-RP-08: batas penerbitan laporan bulanan.
class RiskTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', AppSetting::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'alternate_id' => ['nullable', 'integer', Rule::in(OpinionGivers::alternateCandidates()->pluck('id')->all())],
            'monthly_due_day' => ['sometimes', 'required', 'integer', 'min:1', 'max:'.TeamReportSchedule::MAX_DUE_DAY],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['alternate_id' => __('master-data.risk_team.alternate'), 'monthly_due_day' => __('master-data.risk_team.due_day')];
    }

    public function alternateId(): ?int
    {
        $id = $this->validated('alternate_id');

        return filled($id) ? (int) $id : null;
    }

    public function monthlyDueDay(): ?int
    {
        $day = $this->validated('monthly_due_day');

        return $day !== null ? (int) $day : null;
    }
}
