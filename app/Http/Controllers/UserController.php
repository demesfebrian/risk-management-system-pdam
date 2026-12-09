<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Users\Actions\ChangeUserStatusAction;
use App\Domain\Users\Actions\CreateUserAction;
use App\Domain\Users\Actions\GenerateUsernameAction;
use App\Domain\Users\Actions\ResetPasswordAction;
use App\Domain\Users\Actions\UpdateUserAction;
use App\Domain\Users\Data\UserCredentials;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use App\Http\Inertia\Translations;
use App\Http\Presenters\Present;
use App\Http\Requests\Users\ChangeUserStatusRequest;
use App\Http\Requests\Users\UserRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

// FR-UM-01..06: manajemen akun oleh Super Admin.
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $filters = [
            'search' => $request->string('search')->trim()->toString(),
            'status' => $request->string('status')->toString(),
            'role' => $request->string('role')->toString(),
        ];

        $users = User::query()
            ->with(['roles', 'orgUnits'])
            ->when($filters['search'] !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', '%'.$filters['search'].'%')
                ->orWhere('username', 'like', '%'.$filters['search'].'%')
                ->orWhere('email', 'like', '%'.$filters['search'].'%')))
            ->when(UserStatus::tryFrom($filters['status']), fn (Builder $query, UserStatus $status) => $query->where('status', $status))
            ->when(Role::tryFrom($filters['role']), fn (Builder $query, Role $role) => $query->role($role->value))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('users/index', [
            'pageTranslations' => Translations::groups(['users']),
            'filters' => $filters,
            'options' => [
                'roles' => Present::options(Role::cases()),
                'statuses' => Present::options(UserStatus::cases()),
                'orgUnits' => OrgUnit::query()->orderBy('name')->get()->map(fn (OrgUnit $unit): array => [
                    'value' => (string) $unit->id,
                    'label' => $unit->name,
                    'level' => $unit->level->label(),
                    'isActive' => $unit->is_active,
                ])->all(),
            ],
            'users' => [
                'data' => $users->getCollection()->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'roles' => $user->roles->pluck('name')->map(fn (string $name): array => [
                        'value' => $name,
                        'label' => Role::tryFrom($name)?->label() ?? $name,
                    ])->values()->all(),
                    'orgUnits' => $user->orgUnits->map(fn (OrgUnit $unit): array => ['id' => $unit->id, 'name' => $unit->name])->values()->all(),
                    'status' => Present::status($user->status),
                    'lockedUntil' => $user->isTemporarilyLocked() ? $user->locked_until?->timezone((string) config('app.display_timezone'))->format('H:i') : null,
                    'mustChangePassword' => $user->must_change_password,
                    'lastLogin' => Present::dateTime($user->last_login_at),
                    'can' => [
                        'update' => $actor->can('update', $user),
                        'resetPassword' => $actor->can('resetPassword', $user),
                        'changeStatus' => $actor->can('changeStatus', $user),
                    ],
                    'urls' => [
                        'update' => route('users.update', $user),
                        'resetPassword' => route('users.reset-password', $user),
                        'status' => route('users.status', $user),
                    ],
                ])->all(),
                'meta' => Present::pagination($users),
            ],
            // Password hanya ada di flash sesi untuk satu permintaan dan ditampilkan sekali.
            'credentials' => $request->session()->get('credentials'),
            'can' => ['create' => $actor->can('create', User::class)],
            'urls' => [
                'index' => route('users.index'),
                'store' => route('users.store'),
                'username' => route('users.username'),
            ],
        ]);
    }

    public function username(Request $request, GenerateUsernameAction $generateUsername): JsonResponse
    {
        Gate::authorize('create', User::class);

        $name = $request->string('name')->trim()->toString();

        return response()->json(['username' => $name === '' ? '' : $generateUsername->execute($name)]);
    }

    public function store(UserRequest $request, CreateUserAction $createUser): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $credentials = $createUser->execute(
            trim($request->string('name')->toString()),
            $request->string('username')->toString(),
            $request->email(),
            $request->roles(),
            $request->orgUnitIds(),
            $actor,
        );

        return back()->with('credentials', $this->credentials($credentials));
    }

    public function update(UserRequest $request, User $user, UpdateUserAction $updateUser): RedirectResponse
    {
        $updateUser->execute(
            $user,
            trim($request->string('name')->toString()),
            $request->string('username')->toString(),
            $request->email(),
            $request->roles(),
            $request->orgUnitIds(),
        );

        return back()->with('status', __('users.flash.updated'));
    }

    public function resetPassword(Request $request, User $user, ResetPasswordAction $resetPassword): RedirectResponse
    {
        Gate::authorize('resetPassword', $user);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return back()->with('credentials', $this->credentials($resetPassword->execute($user, $actor)));
    }

    public function status(ChangeUserStatusRequest $request, User $user, ChangeUserStatusAction $changeStatus): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $changeStatus->execute($user, $request->status(), $actor);

        return back()->with('status', __('users.flash.status_changed', ['name' => $user->name]));
    }

    /**
     * @return array{name: string, username: string, password: string}
     */
    private function credentials(UserCredentials $credentials): array
    {
        return [
            'name' => $credentials->user->name,
            'username' => $credentials->user->username,
            'password' => $credentials->password,
        ];
    }
}
