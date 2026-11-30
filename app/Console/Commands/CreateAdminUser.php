<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateAdminUser extends Command
{
    protected $signature = 'admin:create {--reset-password : Explicitly replace the canonical admin password}';

    protected $description = 'Create or restore the canonical admin account';

    public function handle(): int
    {
        return $this->call('admin:ensure', [
            '--reset-password' => $this->option('reset-password'),
        ]);
    }
}
