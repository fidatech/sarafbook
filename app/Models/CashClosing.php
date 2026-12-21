<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashClosing extends Model
{
    protected $guarded = [];

    protected $casts = ['closed_at' => 'datetime', 'balances' => 'array', 'is_locked' => 'boolean'];
}
