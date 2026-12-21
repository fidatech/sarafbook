<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/** Money between us and a reseller: his commission paid out, or client money he handed over. */
class SellerSettlement extends Model
{
    use CentralConnection;

    protected $guarded = [];

    protected $casts = ['paid_on' => 'date', 'cancelled_at' => 'datetime', 'amount' => 'decimal:2'];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }
}
