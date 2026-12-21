<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Currency extends Model
{
    protected $guarded = [];

    protected $casts = ['is_base' => 'boolean', 'is_active' => 'boolean', 'rate_to_usd' => 'decimal:8'];

    public function rates(): HasMany
    {
        return $this->hasMany(ExchangeRate::class);
    }

    public function name(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        return $this->{'name_'.$locale} ?: ($this->name_en ?: $this->code);
    }

    /** Convert an amount of this currency to USD at the current rate (bcmath, 4 decimals). */
    public function toUsd(string $amount): string
    {
        $rate = (string) $this->rate_to_usd;

        return bccomp($rate, '0', 8) === 0 ? '0' : bcdiv($amount, $rate, 4);
    }
}
