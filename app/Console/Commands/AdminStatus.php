<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class AdminStatus extends Command
{
    protected $signature = 'admin:status';

    protected $description = 'Check whether the configured admin account can sign in';

    public function handle(): int
    {
        $email = strtolower(trim((string) config('admin.email')));
        $user = User::withTrashed()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        $this->line("Configured admin email: {$email}");

        if (! $user) {
            $this->error('No account exists for the configured admin email.');
            return self::FAILURE;
        }

        if (! $user->isAdmin()) {
            $this->error("The configured email belongs to a '{$user->role}' account, not an admin.");
            return self::FAILURE;
        }

        if ($user->trashed()) {
            $this->error('The admin account is soft-deleted. Run php artisan admin:ensure to restore it.');
            return self::FAILURE;
        }

        $this->info('The admin account exists, has the admin role, and is active.');
        $this->line('Password status is not checked or displayed.');

        return self::SUCCESS;
    }
}
