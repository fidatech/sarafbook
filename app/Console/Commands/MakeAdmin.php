<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** Create or update a control-panel user (central database). */
class MakeAdmin extends Command
{
    protected $signature = 'atlas:admin {email} {--name=Admin} {--password=}';

    protected $description = 'Create or update a control panel user';

    public function handle(): int
    {
        $password = $this->option('password') ?: $this->secret('Password');
        if (strlen((string) $password) < 8) {
            $this->error('Use at least 8 characters.');

            return self::FAILURE;
        }
        $u = User::query()->firstOrNew(['email' => $this->argument('email')]);
        $u->name = $this->option('name');
        $u->password = $password;
        $u->is_active = true;
        $u->save();
        $this->info("Control panel user {$u->email} is ready.");

        return self::SUCCESS;
    }
}
