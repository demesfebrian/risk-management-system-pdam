<?php

declare(strict_types=1);

namespace App\Http\Requests\Treatments;

use App\Domain\Treatments\Models\RiskTreatment;
use App\Domain\Treatments\Models\TreatmentExtension;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

// FR-RT-06: tenggat baru harus setelah tenggat yang berlaku saat ini.
class ExtensionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        abort_unless($user instanceof User, 403);

        $extension = $this->extension();

        return $extension !== null
            ? $user->can('update', $extension)
            : $user->can('requestExtension', $this->treatment());
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'requested_due_date' => ['required', 'date_format:Y-m-d', 'after:'.$this->treatment()->due_date?->toDateString()],
            'reason' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'requested_due_date.after' => __('treatments.errors.extension_not_later', ['date' => $this->treatment()->due_date?->format('d/m/Y')]),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'requested_due_date' => __('treatments.fields.requested_due_date'),
            'reason' => __('treatments.fields.reason'),
        ];
    }

    public function requestedDueDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', (string) $this->validated('requested_due_date'))->startOfDay();
    }

    public function reason(): string
    {
        return trim((string) $this->validated('reason'));
    }

    public function treatment(): RiskTreatment
    {
        $extension = $this->extension();
        if ($extension !== null) {
            return $extension->treatment;
        }

        $treatment = $this->route('treatment');
        abort_unless($treatment instanceof RiskTreatment, 404);

        return $treatment;
    }

    private function extension(): ?TreatmentExtension
    {
        $extension = $this->route('extension');

        return $extension instanceof TreatmentExtension ? $extension : null;
    }
}
