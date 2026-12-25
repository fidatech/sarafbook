<?php

namespace App\Jobs;

use App\Models\Tenant;
use App\Models\TenantImport;
use App\Services\LegacyImport\LegacyImportRunner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Cache;

/**
 * Imports an uploaded old-system SQL file into one client's database (wipes it first).
 * One import at a time: all imports share the staging database.
 */
class RunLegacyImport implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $timeout = 3600;

    public int $tries = 1;

    public function __construct(public int $importId) {}

    public function middleware(): array
    {
        return [(new WithoutOverlapping('legacy-import'))->releaseAfter(30)->expireAfter(3700)];
    }

    public function handle(LegacyImportRunner $runner): void
    {
        ini_set('memory_limit', '1024M');   // the command line often has only 128 MB
        $record = TenantImport::query()->findOrFail($this->importId);
        $tenant = Tenant::query()->findOrFail($record->tenant_id);
        $key = "import:{$record->id}:progress";

        $runner->onProgress(fn (string $m) => Cache::put($key, $m, 7200))
            ->import($tenant, $record->file_path, $record->options ?? [], false, $record->started_by, $record);

        Cache::forget("tenant:{$tenant->id}:subscription");
        Cache::put($key, 'done', 7200);
    }
}
