<?php

declare(strict_types=1);

namespace App\Http\Requests\Workflow;

use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use App\Domain\Workflow\Models\ApprovalDelegation;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

// FR-UM-08: periode berlaku dan penerima delegasi.
class ApprovalDelegationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ApprovalDelegation::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'delegate_id' => ['required', 'integer', 'exists:users,id'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'delegate_id' => __('delegations.fields.delegate'),
            'starts_on' => __('delegations.fields.starts_on'),
            'ends_on' => __('delegations.fields.ends_on'),
            'reason' => __('delegations.fields.reason'),
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $delegator = $this->user();
            $delegate = User::query()->find($this->integer('delegate_id'));

            if ($delegate === null || $delegator === null) {
                return;
            }

            if ($delegate->is($delegator)) {
                $validator->errors()->add('delegate_id', __('delegations.errors.self'));
            } elseif ($delegate->status !== UserStatus::Active || ! $delegate->can(Permission::RisksApprove->value)) {
                $validator->errors()->add('delegate_id', __('delegations.errors.not_approver'));
            }

            if ($this->startsOn()->lt(ApprovalDelegation::today())) {
                $validator->errors()->add('starts_on', __('delegations.errors.past'));
            }

            $overlaps = ApprovalDelegation::query()
                ->whereNull('revoked_at')
                ->where('delegator_id', $delegator->id)
                ->where('delegate_id', $delegate->id)
                ->whereDate('starts_on', '<=', $this->endsOn()->toDateString())
                ->whereDate('ends_on', '>=', $this->startsOn()->toDateString())
                ->exists();

            if ($overlaps) {
                $validator->errors()->add('starts_on', __('delegations.errors.overlap'));
            }
        }];
    }

    public function delegate(): User
    {
        return User::query()->findOrFail($this->integer('delegate_id'));
    }

    public function startsOn(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->string('starts_on')->toString(), (string) config('app.display_timezone'));
    }

    public function endsOn(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->string('ends_on')->toString(), (string) config('app.display_timezone'));
    }

    public function reason(): ?string
    {
        $reason = trim($this->string('reason')->toString());

        return $reason === '' ? null : $reason;
    }
}
