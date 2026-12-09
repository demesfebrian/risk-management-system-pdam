<?php

declare(strict_types=1);

namespace App\Http\Requests\MasterData;

use App\Domain\MasterData\Models\RiskPeriod;
use Illuminate\Foundation\Http\FormRequest;

// BR-05: alasan pembukaan kembali wajib dan dicatat dalam riwayat periode.
class ReopenPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        $period = $this->route('period');

        return $period instanceof RiskPeriod && ($this->user()?->can('reopen', $period) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:10', 'max:1000']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['reason' => __('master-data.periods.fields.reason')];
    }

    public function reason(): string
    {
        return trim($this->string('reason')->toString());
    }
}
