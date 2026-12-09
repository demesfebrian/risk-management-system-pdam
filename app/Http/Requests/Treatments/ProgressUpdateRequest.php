<?php

declare(strict_types=1);

namespace App\Http\Requests\Treatments;

use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Treatments\Models\TreatmentProgressUpdate;
use App\Domain\Users\Models\User;
use Illuminate\Foundation\Http\FormRequest;

// FR-RT-03: membuat update progres dari halaman mitigasi atau mengubahnya selagi Draft.
class ProgressUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        abort_unless($user instanceof User, 403);

        $update = $this->route('progressUpdate');
        if ($update instanceof TreatmentProgressUpdate) {
            return $user->can('update', $update);
        }

        $treatment = $this->route('treatment');

        return $treatment instanceof RiskTreatment && $user->can('addProgress', $treatment);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'progress' => ['required', 'integer', 'min:0', 'max:100'],
            'note' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'progress' => __('treatments.fields.progress'),
            'note' => __('treatments.fields.note'),
        ];
    }

    public function progress(): int
    {
        return (int) $this->validated('progress');
    }

    public function note(): string
    {
        return trim((string) $this->validated('note'));
    }
}
