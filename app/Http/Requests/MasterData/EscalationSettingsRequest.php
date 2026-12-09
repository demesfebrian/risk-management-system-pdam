<?php

declare(strict_types=1);

namespace App\Http\Requests\MasterData;

use App\Domain\MasterData\Models\AppSetting;
use App\Domain\Workflow\Support\EscalationSettings;
use Illuminate\Foundation\Http\FormRequest;

// FR-WF-05: batas hari kerja eskalasi approval.
class EscalationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', AppSetting::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['days' => ['required', 'integer', 'min:0', 'max:'.EscalationSettings::MAX_DAYS]];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['days' => __('master-data.notifications.escalation.days')];
    }
}
