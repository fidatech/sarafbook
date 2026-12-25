<?php

namespace App\Services\Central;

use App\Models\Central\AdminLog;
use App\Models\Central\Backup;
use App\Models\Tenant;
use App\Models\TenantImport;
use App\Tenancy\Databases;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Removes one client for good: its database, the copies of old data kept by imports, backups, uploaded files,
 * subscription, invoices, payments, tickets and addresses. Nothing is kept, so it cannot be undone.
 *
 * The client itself goes last. If something fails on the way it is still in the list, and the delete can be run
 * again to finish.
 */
class ClientEraser
{
    public function __construct(private Databases $databases) {}

    /** The databases of this client: the live one, a half-made import, and the data kept from before each import. */
    public function databases(Tenant $tenant): array
    {
        $live = $tenant->database()->getName();
        $own = '/^'.preg_quote($live, '/').'(_import|_before_\d{8}_\d{6})?$/';   // never a client whose id only begins the same

        return collect(DB::connection(config('tenancy.database.central_connection'))->select('SELECT SCHEMA_NAME AS n FROM INFORMATION_SCHEMA.SCHEMATA'))
            ->pluck('n')->filter(fn (string $n) => preg_match($own, $n) === 1)->sort()->values()->all();
    }

    public function erase(Tenant $tenant): void
    {
        $id = (string) $tenant->id;
        // the id becomes part of folder names below
        if (! preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]*$/', $id)) {
            throw new RuntimeException('Unexpected client id.');
        }
        if (TenantImport::query()->where('tenant_id', $id)->whereIn('status', ['uploaded', 'queued', 'importing'])->where('updated_at', '>', now()->subMinutes(70))->exists()) {
            throw new RuntimeException(__('An import of this client is running. Wait until it ends.'));
        }

        // nobody works in it any more
        $tenant->forceFill(['status' => 'suspended'])->save();
        Cache::forget("tenant:{$id}:status");

        foreach ($this->databases($tenant) as $name) {
            $this->databases->drop($name);
        }

        foreach (Backup::query()->where('tenant_id', $id)->get() as $backup) {
            File::delete($backup->path());
        }
        foreach (['app/backups/'.$id, 'app/private/imports/'.$id, 'tenant'.$id] as $folder) {
            File::deleteDirectory(storage_path($folder));
            if (is_dir(storage_path($folder))) {
                throw new RuntimeException('The folder '.$folder.' could not be removed.');
            }
        }

        $name = $tenant->name;
        $db = DB::connection(config('tenancy.database.central_connection'));
        $db->transaction(function () use ($tenant, $db, $id, $name) {
            // money first: these two do not go with the client by themselves
            $db->table('payments')->where('tenant_id', $id)->delete();
            $db->table('invoices')->where('tenant_id', $id)->delete();
            $db->table('admin_logs')->where('tenant_id', $id)->delete();
            $tenant->delete();
            AdminLog::record('client.deleted', $name.' ('.$id.')');   // the only trace: who deleted it, and when
        });

        foreach (['subscription', 'announcements', 'status', 'pending_in'] as $key) {
            Cache::forget("tenant:{$id}:{$key}");
        }
        Cache::forget('spatie.permission.cache.'.$id);
    }
}
