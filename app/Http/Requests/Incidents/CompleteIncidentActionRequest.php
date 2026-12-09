<?php

declare(strict_types=1);

namespace App\Http\Requests\Incidents;

use App\Domain\Incidents\Models\IncidentAction;
use Illuminate\Foundation\Http\FormRequest;

// FR-LE-05: tindakan korektif ditandai selesai oleh PIC dengan catatan.
class CompleteIncidentActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $action = $this->route('action');

        return $action instanceof IncidentAction && ($this->user()?->can('complete', $action) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['completion_note' => ['required', 'string', 'max:2000']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['completion_note' => __('incidents.fields.completion_note')];
    }

    public function note(): string
    {
        return trim((string) $this->validated('completion_note'));
    }
}
