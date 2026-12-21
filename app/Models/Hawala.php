<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Hawala extends Model
{
    public const IN = 'in';

    public const OUT = 'out';

    protected $guarded = [];

    protected $casts = ['posted_at' => 'datetime', 'paid_at' => 'datetime'];

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'partner_account_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'customer_account_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function transactions(): MorphMany
    {
        return $this->morphMany(Transaction::class, 'reference');
    }
}
