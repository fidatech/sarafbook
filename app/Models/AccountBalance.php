<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cached totals per account and currency, kept in step with transaction_lines by the Ledger service.
 */
class AccountBalance extends Model
{
    public $incrementing = false;

    public const CREATED_AT = null;

    protected $primaryKey = null;

    protected $guarded = [];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /** Credit − debit: positive = we owe the account holder (جمع), negative = they owe us (بنام). */
    public function getBalanceAttribute(): string
    {
        return bcsub((string) $this->credit_total, (string) $this->debit_total, 4);
    }
}
