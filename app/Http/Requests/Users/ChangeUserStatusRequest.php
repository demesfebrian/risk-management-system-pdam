<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-UM-04: kunci, buka kunci, nonaktifkan, dan aktifkan kembali akun; tidak berlaku untuk akun sendiri.
class ChangeUserStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target instanceof User && ($this->user()?->can('changeStatus', $target) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(UserStatus::class)]];
    }

    public function status(): UserStatus
    {
        return UserStatus::from($this->string('status')->toString());
    }
}
