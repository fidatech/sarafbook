<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    public const TYPES = ['customer', 'saraf', 'bank', 'cash', 'income', 'expense', 'equity', 'system'];

    /** Accounts whose normal balance is a debit (shown as debit − credit). */
    public const DEBIT_NORMAL = ['cash', 'expense'];

    public const CASH = 'cash_main';

    public const WALK_IN = 'walk_in';

    public const FX_POSITION = 'fx_position';

    public const COMMISSION_INCOME = 'commission_income';

    public const GENERAL_EXPENSE = 'general_expense';

    public const OPENING_EQUITY = 'opening_equity';

    public const LEGACY_CLEARING = 'legacy_clearing';

    public const HAWALA_PAYABLE = 'hawala_payable';

    protected $guarded = [];

    protected $casts = ['is_system' => 'boolean', 'is_active' => 'boolean'];

    public static function system(string $key): self
    {
        return static::query()->where('system_key', $key)->firstOrFail();
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(AccountGrade::class, 'grade_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(TransactionLine::class);
    }

    public function balances(): HasMany
    {
        return $this->hasMany(AccountBalance::class);
    }

    public function isDebitNormal(): bool
    {
        return in_array($this->type, self::DEBIT_NORMAL, true);
    }
}
