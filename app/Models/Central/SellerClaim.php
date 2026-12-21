<?php

namespace App\Models\Central;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/** A reseller reports that a client paid him; staff confirm it (it becomes a payment) or reject it. */
class SellerClaim extends Model
{
    use CentralConnection;

    protected $guarded = [];

    protected $casts = ['paid_on' => 'date', 'decided_at' => 'datetime', 'amount' => 'decimal:2'];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
