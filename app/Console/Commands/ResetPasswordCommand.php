<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Users\Actions\ResetPasswordAction;
use App\Domain\Users\Models\User;
use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;

// Jalan pemulihan bila satu-satunya Super Admin lupa password: hanya pengelola server yang punya akses CLI.
class ResetPasswordCommand extends Command
{
    protected $signature = 'rms:reset-password {username : Username akun yang direset}';

    protected $description = 'Men-generate ulang password akun dan membuka kuncinya';

    public function handle(ResetPasswordAction $resetPassword): int
    {
        $user = User::query()->where('username', (string) $this->argument('username'))->first();

        if ($user === null) {
            $this->components->error(__('install.reset.not_found'));

            return self::FAILURE;
        }

        if ($this->input->isInteractive() && ! confirm(__('install.reset.confirm', ['username' => $user->username]), default: false)) {
            return self::FAILURE;
        }

        $credentials = $resetPassword->execute($user, null);

        $this->components->info(__('install.reset.done'));
        $this->components->twoColumnDetail(__('auth.fields.username'), $credentials->user->username);
        $this->components->twoColumnDetail(__('auth.fields.password'), $credentials->password);
        $this->components->warn(__('install.password_once'));

        return self::SUCCESS;
    }
}
