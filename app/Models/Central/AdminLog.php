<?php

namespace App\Models\Central;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/** What the staff did in the control panel. */
class AdminLog extends Model
{
    use CentralConnection;

    public const UPDATED_AT = null;

    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $action, ?string $description = null, ?string $tenantId = null): void
    {
        static::query()->create([
            'user_id' => auth()->id(), 'tenant_id' => $tenantId, 'action' => $action,
            'description' => $description ? mb_substr($description, 0, 500) : null, 'ip' => request()->ip(),
        ]);
    }
}
