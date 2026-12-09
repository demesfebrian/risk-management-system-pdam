<?php

declare(strict_types=1);

namespace App\Http\Requests\Incidents;

use App\Domain\Incidents\Models\Incident;
use App\Domain\Incidents\Models\IncidentAction;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-LE-05: tindakan korektif insiden.
class IncidentActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        abort_unless($user instanceof User, 403);

        $action = $this->route('action');
        if ($action instanceof IncidentAction) {
            return $user->can('update', $action);
        }

        return $user->can('manageActions', $this->incident());
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:2000'],
            'pic_id' => ['required', 'integer', Rule::in($this->incident()->picCandidates()->pluck('id')->all())],
            'due_date' => ['required', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'description' => __('incidents.fields.action_description'),
            'pic_id' => __('incidents.fields.pic'),
            'due_date' => __('incidents.fields.due_date'),
        ];
    }

    public function description(): string
    {
        return trim((string) $this->validated('description'));
    }

    public function picId(): int
    {
        return (int) $this->validated('pic_id');
    }

    public function dueDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', (string) $this->validated('due_date'))->startOfDay();
    }

    private function incident(): Incident
    {
        $incident = $this->route('incident');
        abort_unless($incident instanceof Incident, 404);

        return $incident;
    }
}
