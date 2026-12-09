<?php

declare(strict_types=1);

namespace App\Http\Requests\MasterData;

use App\Domain\MasterData\Models\RiskPeriod;
use Illuminate\Foundation\Http\FormRequest;

// BR-05: catatan penutupan periode bersifat opsional.
class ClosePeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        $period = $this->route('period');

        return $period instanceof RiskPeriod && ($this->user()?->can('close', $period) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['note' => ['nullable', 'string', 'max:1000']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['note' => __('master-data.periods.fields.note')];
    }

    public function note(): ?string
    {
        $value = trim($this->string('note')->toString());

        return $value !== '' ? $value : null;
    }
}
