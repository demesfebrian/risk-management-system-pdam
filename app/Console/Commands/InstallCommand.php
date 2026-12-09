<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Users\Actions\CreateUserAction;
use App\Domain\Users\Actions\GenerateUsernameAction;
use App\Domain\Users\Enums\Role;
use App\Domain\Users\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\text;

// OSR-03: akun Super Admin pertama dibuat lewat CLI, bukan password bawaan di kode atau seeder.
class InstallCommand extends Command
{
    protected $signature = 'rms:install
        {--name= : Nama lengkap Super Admin}
        {--username= : Username (default dibentuk dari nama)}
        {--email= : Email (opsional)}';

    protected $description = 'Menyiapkan peran dan membuat akun Super Admin pertama';

    public function handle(GenerateUsernameAction $generateUsername, CreateUserAction $createUser): int
    {
        $this->callSilently('db:seed', ['--class' => RolesAndPermissionsSeeder::class, '--force' => true]);

        if (User::role(Role::SuperAdmin->value)->exists()) {
            $this->components->error(__('install.already_installed'));

            return self::FAILURE;
        }

        $interactive = $this->input->isInteractive();

        $name = $this->option('name') ?: ($interactive ? text(label: __('install.prompt_name'), required: true) : '');
        $suggested = $name !== '' ? $generateUsername->execute((string) $name) : '';
        $username = $this->option('username')
            ?: ($interactive ? text(label: __('install.prompt_username'), default: $suggested, required: true) : $suggested);
        $email = $this->option('email') ?: (($interactive ? text(label: __('install.prompt_email')) : '') ?: null);

        $validator = Validator::make(
            ['name' => $name, 'username' => $username, 'email' => $email],
            [
                'name' => ['required', 'string', 'max:255'],
                'username' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username'],
                'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $credentials = $createUser->execute(
            name: (string) $name,
            username: (string) $username,
            email: $email !== null ? (string) $email : null,
            roles: [Role::SuperAdmin],
            orgUnitIds: [],
            actor: null,
        );

        $this->components->info(__('install.created'));
        $this->components->twoColumnDetail(__('auth.fields.username'), $credentials->user->username);
        $this->components->twoColumnDetail(__('auth.fields.password'), $credentials->password);
        $this->components->warn(__('install.password_once'));

        return self::SUCCESS;
    }
}
