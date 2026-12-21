<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\Central\Backups;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** A client downloads a copy of its own database (and only its own) as an SQL file. */
class BackupController extends Controller
{
    public function download(Backups $backups): BinaryFileResponse
    {
        @set_time_limit(600);
        $tenant = tenant();
        try {
            $path = $backups->dumpTo($tenant, storage_path('app/backups/'.$tenant->id.'/download-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.sql.gz'));
        } catch (\Throwable $e) {
            report($e);
            abort(503, __('The backup could not be made. Please try again or ask support.'));
        }
        activity('settings')->log('backup downloaded');

        return response()->download($path, preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $tenant->id).'-'.now()->format('Y-m-d-Hi').'.sql.gz', ['Content-Type' => 'application/gzip'])
            ->deleteFileAfterSend(true);
    }
}
