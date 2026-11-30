<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class EnsureAdminUser extends Command
{
    protected $signature = 'admin:ensure {--reset-password : Explicitly replace the canonical admin password}';

    protected $description = 'Create the canonical admin account when it is missing';

    public function handle(): int
    {
        $email = strtolower(trim((string) config('admin.email')));
        $admin = User::withTrashed()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if ($admin?->isAdmin()) {
            if ($admin->trashed()) {
                $admin->restore();
                $this->info('Canonical admin account restored.');
            }

            if ($this->option('reset-password')) {
                $password = $this->resolvePassword();
                if ($password === null) {
                    return self::FAILURE;
                }

                if (! Hash::check($password, $admin->password)) {
                    $admin->update(['password' => Hash::make($password)]);
                    $this->info('Canonical admin password reset.');
                } else {
                    $this->info('Canonical admin password is already current.');
                }
            } elseif (! $admin->trashed()) {
                $this->info("Canonical admin account {$email} already exists; its password was left unchanged.");
            }

            return self::SUCCESS;
        }

        if ($admin) {
            $this->error("Cannot create the admin account because {$email} belongs to a non-admin user.");
            return self::FAILURE;
        }

        $password = $this->resolvePassword();
        if ($password === null) {
            return self::FAILURE;
        }

        User::create([
            'name' => config('admin.name', 'Admin User'),
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $this->info('Canonical admin account created.');
        return self::SUCCESS;
    }

    private function resolvePassword(): ?string
    {
        $password = config('admin.password');
        if (is_string($password) && strlen($password) >= 12) {
            return $password;
        }

        if ($this->input->isInteractive()) {
            $password = $this->secret('Admin password (at least 12 characters)');
            $confirmation = $this->secret('Confirm admin password');

            if (! is_string($password) || strlen($password) < 12) {
                $this->error('The admin password must be at least 12 characters.');
                return null;
            }

            if (! hash_equals($password, (string) $confirmation)) {
                $this->error('The admin passwords do not match.');
                return null;
            }

            return $password;
        }

        $this->error('Set ADMIN_PASSWORD to at least 12 characters, or run this command interactively to enter it securely.');
        return null;
    }
}
