<?php

namespace App\Models\Central;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/** A gzipped SQL copy of one client's database, under storage/app/backups. */
class Backup extends Model
{
    use CentralConnection;

    public const UPDATED_AT = null;

    protected $guarded = [];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function path(): string
    {
        return storage_path('app/backups/'.$this->file);
    }
}
