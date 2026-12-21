<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountGrade extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class, 'grade_id');
    }

    public function name(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        return $this->{'name_'.$locale} ?: ($this->name_en ?: $this->code);
    }
}
