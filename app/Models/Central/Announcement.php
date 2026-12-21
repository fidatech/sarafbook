<?php

namespace App\Models\Central;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/** A notice shown at the top of the client app: to every client, or to one. */
class Announcement extends Model
{
    use CentralConnection;

    protected $guarded = [];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'is_active' => 'boolean'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** Announcements showing today for this client. */
    public function scopeShowingFor(Builder $q, string $tenantId): Builder
    {
        $today = now()->toDateString();

        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('tenant_id')->orWhere('tenant_id', $tenantId))
            ->where(fn ($w) => $w->whereNull('starts_on')->orWhere('starts_on', '<=', $today))
            ->where(fn ($w) => $w->whereNull('ends_on')->orWhere('ends_on', '>=', $today));
    }
}
