<?php

namespace Tests\Feature\Concerns;

use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Tenancy\TenantSetup;
use Illuminate\Support\Facades\DB;

/** A throw-away client (own database) with an owner and a cashier. Needs MySQL/MariaDB. */
trait UsesClient
{
    protected Tenant $client;

    protected function makeClient(string $id): void
    {
        try {
            DB::connection()->getPdo();
            if (DB::connection()->getDriverName() !== 'mysql') {
                $this->markTestSkipped('Needs MySQL or MariaDB.');
            }
        } catch (\Throwable) {
            $this->markTestSkipped('Needs MySQL or MariaDB.');
        }
        $this->artisan('migrate', ['--force' => true]);
        Tenant::find($id)?->delete();
        $this->client = Tenant::query()->create(['id' => $id, 'name' => 'Test Sarafi', 'status' => 'active', 'locale' => 'en']);
        $this->client->domains()->create(['domain' => $id.'.localhost']);
        Subscription::query()->create(['tenant_id' => $id, 'status' => 'active', 'starts_at' => now(), 'ends_at' => now()->addYear()]);
        $this->client->run(function () {
            app(TenantSetup::class)->run(true);
            User::query()->create(['name' => 'Owner', 'email' => 'owner@test.af', 'password' => 'secret123', 'is_active' => true, 'locale' => 'en'])->assignRole('Owner');
            User::query()->create(['name' => 'Cashier', 'email' => 'cashier@test.af', 'password' => 'secret123', 'is_active' => true, 'locale' => 'en'])->assignRole('Cashier');
        });
    }

    protected function dropClient(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        if (isset($this->client)) {
            $this->client->delete();
        }
    }
}
