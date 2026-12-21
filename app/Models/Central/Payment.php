<?php

namespace App\Models\Central;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/** Money a client paid us (US dollars). */
class Payment extends Model
{
    use CentralConnection;

    public const METHODS = ['cash' => 'In cash', 'bank' => 'Bank transfer', 'hesabpay' => 'HesabPay', 'hawala' => 'Hawala', 'other' => 'Other'];

    protected $guarded = [];

    protected $casts = ['paid_on' => 'date', 'cancelled_at' => 'datetime', 'amount' => 'decimal:2', 'commission' => 'decimal:2', 'collected_by_seller' => 'boolean'];

    public function scopeValid(Builder $q): Builder
    {
        return $q->whereNull($q->qualifyColumn('cancelled_at'));
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
