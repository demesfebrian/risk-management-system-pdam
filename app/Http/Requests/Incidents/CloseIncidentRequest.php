<?php

declare(strict_types=1);

namespace App\Http\Requests\Incidents;

use App\Domain\Incidents\Models\Incident;
use Illuminate\Foundation\Http\FormRequest;

// FR-LE-05: insiden ditutup setelah semua tindakan korektif selesai.
class CloseIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $incident = $this->route('incident');

        return $incident instanceof Incident && ($this->user()?->can('close', $incident) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['closing_note' => ['nullable', 'string', 'max:2000']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['closing_note' => __('incidents.fields.closing_note')];
    }

    public function note(): ?string
    {
        $note = $this->validated('closing_note');

        return filled($note) ? trim((string) $note) : null;
    }
}
