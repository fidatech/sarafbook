<?php

namespace App\Jobs;

use App\Models\TenantImport;
use App\Services\LegacyImport\LegacyImportRunner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Loads an uploaded SQL file into staging and checks it, before anybody confirms the import. Not done in the web
 * request: a large file takes longer than a web server waits. The one queue worker keeps it apart from a running
 * import, which uses the same staging database.
 */
class PrecheckLegacyImport implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $timeout = 3600;

    public int $tries = 1;

    public function __construct(public int $importId) {}

    public function handle(LegacyImportRunner $runner): void
    {
        ini_set('memory_limit', '1024M');
        $record = TenantImport::query()->findOrFail($this->importId);
        if ($record->status !== 'uploaded') {
            return;
        }
        Cache::put("import:{$record->id}:progress", __('Reading and checking the file…'), 7200);
        try {
            $record->update(['precheck' => $runner->precheck($record->file_path), 'status' => 'checked']);
        } catch (Throwable $e) {
            $this->failed($e);
        }
    }

    /** Also called when the worker itself stopped, so the page never waits forever. */
    public function failed(?Throwable $e): void
    {
        TenantImport::query()->whereKey($this->importId)->where('status', 'uploaded')
            ->update(['status' => 'failed', 'error' => __('The file could not be read: :e', ['e' => mb_substr((string) $e?->getMessage(), 0, 1000)])]);
    }
}
