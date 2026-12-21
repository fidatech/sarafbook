<?php

namespace App\Models\Central;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/** A reseller: sells the system to Sarafis and earns a commission on what they pay. Signs in to /reseller. */
class Seller extends Authenticatable
{
    use CentralConnection;

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed', 'is_active' => 'boolean', 'commission_value' => 'decimal:2', 'last_login_at' => 'datetime'];

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(SellerSettlement::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(SellerClaim::class);
    }

    /** Commission on a payment of this amount. */
    public function commissionFor(string $amount): string
    {
        return $this->commission_type === 'flat'
            ? (string) $this->commission_value
            : bcdiv(bcmul($amount, (string) $this->commission_value, 4), '100', 2);
    }

    /**
     * Where we stand with him, in dollars. Positive: we owe him; negative: he owes us.
     * Earned commission, less money he collected from clients and kept, less what we paid him, plus what he handed over.
     *
     * @return array{earned:string, collected:string, paid:string, received:string, balance:string}
     */
    public function account(): array
    {
        $p = $this->payments()->valid();
        $earned = (string) (clone $p)->sum('commission');
        $collected = (string) (clone $p)->where('collected_by_seller', true)->sum('amount');
        $s = $this->settlements()->whereNull('cancelled_at');
        $paid = (string) (clone $s)->where('direction', 'out')->sum('amount');
        $received = (string) (clone $s)->where('direction', 'in')->sum('amount');

        return [
            'earned' => $earned, 'collected' => $collected, 'paid' => $paid, 'received' => $received,
            'balance' => bcsub(bcadd($earned, $received, 2), bcadd($collected, $paid, 2), 2),
        ];
    }
}
