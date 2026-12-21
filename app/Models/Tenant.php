<?php

namespace App\Models;

use App\Models\Central\Backup;
use App\Models\Central\Invoice;
use App\Models\Central\Payment;
use App\Models\Central\Seller;
use App\Models\Central\Ticket;
use App\Support\Central\Settings;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

/**
 * A client (one Sarafi business). Each tenant has its own database.
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    protected $keyType = 'string';

    /** Ids are slugs chosen in the control panel, never auto-incremented. */
    public function getIncrementing()
    {
        return false;
    }

    public static function getCustomColumns(): array
    {
        return ['id', 'name', 'status', 'locale', 'seller_id', 'owner_name', 'owner_phone', 'owner_email', 'province', 'notes', 'review', 'created_at', 'updated_at'];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function imports(): HasMany
    {
        return $this->hasMany(TenantImport::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function backups(): HasMany
    {
        return $this->hasMany(Backup::class);
    }

    /** The latest subscription (there is one per client in practice). */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany('id');
    }

    /** Address of the client app, https. */
    public function url(string $path = '/'): string
    {
        $domain = $this->domains->first()?->domain;

        return $domain ? 'https://'.$domain.$path : '#';
    }

    /** Where the client stands: trial, active, ends_soon, expired, suspended. */
    public function state(): string
    {
        if ($this->status === 'suspended') {
            return 'suspended';
        }
        $s = $this->subscription;
        if (! $s) {
            return 'trial';
        }
        if (! $s->isUsable()) {
            return 'expired';
        }
        $until = $s->status === 'trial' ? $s->trial_ends_at : $s->ends_at;
        if ($s->status === 'active' && $until && $until->lte(now()->addDays((int) Settings::get('renewal_warning_days')))) {
            return 'ends_soon';
        }

        return $s->status === 'trial' ? 'trial' : 'active';
    }
}
