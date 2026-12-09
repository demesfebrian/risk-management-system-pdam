<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-UM-02, FR-UM-05, FR-UM-06: akun dibuat Super Admin; Risk Owner dan Risk Officer wajib punya unit kerja.
class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->target();

        return $this->user()?->can($target !== null ? 'update' : 'create', $target ?? User::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $ignore = $this->target()?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($ignore)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignore)],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [Rule::enum(Role::class)],
            'org_unit_ids' => [
                Rule::requiredIf(fn (): bool => array_intersect((array) $this->input('roles'), [Role::RiskOwner->value, Role::RiskOfficer->value]) !== []),
                'array',
            ],
            'org_unit_ids.*' => ['integer', Rule::exists('org_units', 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('users.fields.name'),
            'username' => __('users.fields.username'),
            'email' => __('users.fields.email'),
            'roles' => __('users.fields.roles'),
            'org_unit_ids' => __('users.fields.org_units'),
        ];
    }

    /**
     * @return list<Role>
     */
    public function roles(): array
    {
        return array_values(array_map(fn (mixed $role): Role => Role::from((string) $role), (array) $this->validated('roles')));
    }

    /**
     * @return list<int>
     */
    public function orgUnitIds(): array
    {
        return array_values(array_map('intval', (array) $this->validated('org_unit_ids', [])));
    }

    public function email(): ?string
    {
        $email = $this->validated('email');

        return is_string($email) && $email !== '' ? $email : null;
    }

    private function target(): ?User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : null;
    }
}
