<?php

namespace App\Models\Central;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/** A bill sent to a client for a period of service. */
class Invoice extends Model
{
    use CentralConnection;

    protected $guarded = [];

    protected $casts = ['lines' => 'array', 'from_date' => 'date', 'to_date' => 'date', 'due_on' => 'date', 'paid_on' => 'date', 'total' => 'decimal:2'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function paidAmount(): string
    {
        return (string) $this->payments()->whereNull('cancelled_at')->sum('amount');
    }
}
