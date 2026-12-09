<?php

declare(strict_types=1);

namespace App\Http\Requests\MasterData;

use App\Domain\Incidents\Support\Rupiah;
use App\Domain\MasterData\Models\AppSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

// FR-LE-06: ambang kosong berarti eskalasi dinonaktifkan.
class EscalationThresholdRequest extends FormRequest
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
        return ['threshold' => ['nullable', 'string', 'max:30']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['threshold' => __('incidents.escalation.threshold')];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $input = trim($this->string('threshold')->toString());
            if ($input === '' || $validator->errors()->has('threshold')) {
                return;
            }

            $amount = Rupiah::parse($input);
            if ($amount === null) {
                $validator->errors()->add('threshold', __('incidents.errors.amount'));
            } elseif ((float) $amount <= 0) {
                $validator->errors()->add('threshold', __('incidents.escalation.errors.positive'));
            }
        }];
    }

    public function amount(): ?string
    {
        $input = trim($this->string('threshold')->toString());

        return $input === '' ? null : Rupiah::parse($input);
    }
}
