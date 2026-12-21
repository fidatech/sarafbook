<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\Tenancy\ClientCreator;
use Illuminate\Console\Command;

/** Create a client from the command line (the deploy uses it for the demo client). */
class CreateClient extends Command
{
    protected $signature = 'atlas:client {id} {name} {--domain=} {--owner-name=Owner} {--owner-email=} {--owner-password=} {--locale=fa} {--trial=14}';

    protected $description = 'Create a client with its own database and an owner user';

    public function handle(ClientCreator $creator): int
    {
        if (Tenant::find($this->argument('id'))) {
            $this->info('The client '.$this->argument('id').' exists already.');

            return self::SUCCESS;
        }
        $domain = $this->option('domain') ?: $this->argument('id').'.'.config('atlas.client_domain');
        $password = $this->option('owner-password') ?: $this->secret('Owner password');
        $creator->create([
            'id' => $this->argument('id'), 'name' => $this->argument('name'), 'domain' => $domain, 'locale' => $this->option('locale'),
            'trial_days' => (int) $this->option('trial'), 'owner_name' => $this->option('owner-name'),
            'owner_email' => $this->option('owner-email'), 'owner_password' => $password,
        ]);
        $this->info("Client created: https://{$domain}");

        return self::SUCCESS;
    }
}
