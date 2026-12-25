<?php

namespace App\Services\LegacyImport;

use App\Models\Tenant;
use App\Models\TenantImport;
use App\Tenancy\Databases;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

/**
 * Runs a whole import for one client: load the dump into staging, pre-check, wipe the client
 * database, import and reconcile. Used by the console command and by the control panel's job.
 */
class LegacyImportRunner
{
    /** @var callable|null */
    private $progress;

    public function onProgress(callable $cb): static
    {
        $this->progress = $cb;

        return $this;
    }

    private function say(string $message): void
    {
        $this->progress && ($this->progress)($message);
    }

    /** Load a dump into staging and pre-check it. */
    public function precheck(string $path): array
    {
        $loader = new SqlDumpLoader;
        $this->say('Loading the SQL file into the staging database');
        $loader->prepare();
        $statements = $loader->load($path);

        return (new PreCheck)->run() + ['statements' => $statements];
    }

    /**
     * @param  array{currency_codes?:array<int,string>, rates?:array<string,string>}  $options
     */
    public function import(Tenant $tenant, string $path, array $options = [], bool $alreadyLoaded = false, ?int $userId = null, ?TenantImport $record = null): TenantImport
    {
        $values = [
            'tenant_id' => $tenant->getTenantKey(),
            'file_path' => $path,
            'file_hash' => hash_file('sha256', $path),
            'file_size' => filesize($path) ?: 0,
            'status' => 'importing',
            'options' => $options,
            'started_by' => $userId,
            'started_at' => now(),
            'error' => null,
        ];
        if ($record) {
            $record->update($values);
        } else {
            $record = TenantImport::query()->create($values + ['file_name' => basename($path)]);
        }

        try {
            $pre = $alreadyLoaded ? (new PreCheck)->run() : $this->precheck($path);
            $record->update(['precheck' => $pre]);

            $unmatched = array_filter($pre['currencies'] ?? [], fn ($c) => $c['code'] === null && ! isset($options['currency_codes'][$c['legacy_id']]));
            if (! empty($pre['blocking']) && (! isset($pre['currencies']) || $unmatched)) {
                throw new ImportFailed(implode(' ', $pre['blocking']));
            }

            // Import into a separate work database; the client's live database is swapped only after every
            // reconciliation check passes. A failed import leaves the live data exactly as it was.
            $live = $tenant->database()->getName();
            $work = $live.'_import';
            $central = DB::connection(config('tenancy.database.central_connection'));
            $databases = app(Databases::class);
            $databases->drop($work);
            $databases->create($work);

            try {
                tenancy()->initialize($tenant);
                config(['database.connections.tenant.database' => $work]);
                DB::purge('tenant');
                // a permission cache of its own: the live site goes on working on the live database meanwhile
                config(['permission.cache.key' => 'spatie.permission.cache.import.'.$work]);
                app(PermissionRegistrar::class)->initializeCache();
                app(PermissionRegistrar::class)->forgetCachedPermissions();
                $this->say('Preparing a fresh database');
                Artisan::call('migrate', ['--database' => 'tenant', '--path' => database_path('migrations/tenant'), '--realpath' => true, '--force' => true]);
                $report = (new LegacyImporter($options))->onProgress(fn ($m) => $this->say($m))->run();
            } catch (Throwable $e) {
                tenancy()->end();
                DB::purge('tenant');
                $databases->drop($work);
                throw $e;
            }
            tenancy()->end();
            DB::purge('tenant');

            $this->say('Switching the client to the imported data');
            $report['previous_data_kept_in'] = $this->swap($central, $live, $work);
            $this->forgetCache($tenant, $work);
            $record->update(['status' => 'succeeded', 'report' => $report, 'finished_at' => now()]);
        } catch (ImportFailed $e) {
            $record->update(['status' => 'failed', 'error' => $e->getMessage(), 'report' => $e->report ?: null, 'finished_at' => now()]);
        } catch (Throwable $e) {
            $record->update(['status' => 'failed', 'error' => get_class($e).': '.$e->getMessage(), 'finished_at' => now()]);
            report($e);
        }

        return $record->fresh();
    }

    /** What the live site remembers of the old data: permissions with their ids, and the number of waiting hawalas. */
    private function forgetCache(Tenant $tenant, string $work): void
    {
        foreach (['spatie.permission.cache.'.$tenant->id, 'spatie.permission.cache.import.'.$work, "tenant:{$tenant->id}:pending_in"] as $key) {
            Cache::forget($key);
        }
    }

    /**
     * Move the live tables into a dated backup database and the imported tables into the live database,
     * in one RENAME TABLE statement (atomic in MySQL/MariaDB). Returns the backup database name.
     */
    private function swap(Connection $db, string $live, string $work): string
    {
        $backup = $live.'_before_'.now()->format('Ymd_His');
        $tables = fn (string $schema) => array_map(fn ($r) => $r->t, $db->select('SELECT table_name AS t FROM information_schema.tables WHERE table_schema = ?', [$schema]));

        $databases = app(Databases::class);
        if (! $databases->exists($live)) {
            $databases->create($live);
        }
        $databases->create($backup);
        $pairs = [];
        foreach ($tables($live) as $t) {
            $pairs[] = "`{$live}`.`{$t}` TO `{$backup}`.`{$t}`";
        }
        foreach ($tables($work) as $t) {
            $pairs[] = "`{$work}`.`{$t}` TO `{$live}`.`{$t}`";
        }
        $db->statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            $db->statement('RENAME TABLE '.implode(', ', $pairs));
        } finally {
            $db->statement('SET FOREIGN_KEY_CHECKS=1');
        }
        $databases->drop($work);

        return $backup;
    }
}
