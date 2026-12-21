<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class Plan extends Model
{
    use CentralConnection;

    protected $guarded = [];

    protected $casts = ['features' => 'array', 'is_active' => 'boolean', 'price' => 'decimal:2'];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
