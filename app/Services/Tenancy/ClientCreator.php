<?php

namespace App\Services\Tenancy;

use App\Models\Setting;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;

/** A new client: own database, standard accounts/roles/currencies, owner user and a subscription. */
class ClientCreator
{
    /**
     * @param  array{id:string,name:string,domain:string,locale?:string,plan_id?:?int,trial_days?:int,owner_phone?:?string,province?:?string,seller_id?:?int,review?:?string,owner_name:string,owner_email:string,owner_password:string}  $data
     */
    public function create(array $data): Tenant
    {
        $locale = $data['locale'] ?? 'fa';
        $tenant = Tenant::query()->create([
            'id' => $data['id'], 'name' => $data['name'], 'status' => 'active', 'locale' => $locale,
            'owner_name' => $data['owner_name'], 'owner_email' => $data['owner_email'], 'owner_phone' => $data['owner_phone'] ?? null,
            'province' => $data['province'] ?? null, 'seller_id' => $data['seller_id'] ?? null, 'review' => $data['review'] ?? null,
        ]);
        $tenant->domains()->create(['domain' => strtolower($data['domain'])]);
        $tenant->run(function () use ($data, $locale) {
            app(TenantSetup::class)->run(true);
            Setting::put('company_name', $data['name']);
            Setting::put('locale', $locale);
            User::query()->create(['name' => $data['owner_name'], 'email' => $data['owner_email'], 'password' => $data['owner_password'], 'is_active' => true])
                ->assignRole('Owner');
        });
        Subscription::query()->create([
            'tenant_id' => $tenant->id, 'plan_id' => $data['plan_id'] ?? null, 'status' => 'trial',
            'starts_at' => now(), 'trial_ends_at' => now()->addDays($data['trial_days'] ?? 14)->endOfDay(),
        ]);

        return $tenant;
    }
}
