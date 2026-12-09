<?php

declare(strict_types=1);

namespace App\Http\Requests\Workflow;

use App\Domain\Workflow\Contracts\Approvable;
use App\Domain\Workflow\Enums\ApprovalAction;
use App\Http\Workflow\WorkflowTransition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Http\FormRequest;

// FR-WF-02. Dokumen dipilih lewat alias morph map, sehingga satu route melayani semua modul.
class WorkflowTransitionRequest extends FormRequest
{
    private (Approvable&Model)|null $resolved = null;

    public function authorize(): bool
    {
        return $this->user()?->can(WorkflowTransition::ABILITIES[$this->approvalAction()->value], $this->document()) ?? false;
    }

    public function approvalAction(): ApprovalAction
    {
        return ApprovalAction::tryFrom((string) $this->route('action')) ?? abort(404);
    }

    public function document(): Approvable&Model
    {
        if ($this->resolved === null) {
            $class = Relation::getMorphedModel((string) $this->route('type'));
            abort_if($class === null || ! is_subclass_of($class, Approvable::class), 404);

            /** @var Approvable&Model $document */
            $document = $class::query()->findOrFail((int) $this->route('id'));
            $this->resolved = $document;
        }

        return $this->resolved;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return WorkflowTransition::commentRules($this->approvalAction(), 'comment');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['comment.required' => __('workflow.errors.comment_required')];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['comment' => __('workflow.comment')];
    }

    public function comment(): ?string
    {
        $comment = $this->validated('comment');

        return is_string($comment) && trim($comment) !== '' ? $comment : null;
    }
}
