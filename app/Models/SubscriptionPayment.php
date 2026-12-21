<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class SubscriptionPayment extends Model
{
    use CentralConnection;

    protected $guarded = [];

    protected $casts = ['paid_at' => 'datetime', 'amount' => 'decimal:2'];
}
