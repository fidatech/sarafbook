<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\PrecheckLegacyImport;
use App\Models\Tenant;
use App\Models\TenantImport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Step 1 of an import: receive the SQL file of the old system.
 *
 * The browser sends the file in small pieces, one after the other. So the size of the file does not depend on the
 * upload limit of the web server, and on a weak line only a lost piece is sent again, not the whole file.
 * With the last piece the file is complete, and it is read and checked in the background (PrecheckLegacyImport).
 */
class ImportController extends Controller
{
    /** Largest file, in megabytes. */
    public const MAX_MB = 100;

    /** Bytes of one piece. Below 2 MB, the smallest upload limit PHP comes with. */
    public const PIECE = 1048576;

    public function upload(Request $request, Tenant $tenant): JsonResponse
    {
        $data = $request->validate([
            'upload' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:200'],
            'size' => ['required', 'integer', 'min:1', 'max:'.self::MAX_MB * 1048576],
            'offset' => ['required', 'integer', 'min:0'],
            'piece' => ['required', 'file', 'max:'.self::PIECE / 1024],
        ], [
            'size.min' => __('The file is empty.'),
            'size.max' => __('The file is larger than :s.', ['s' => self::MAX_MB.' MB']),
        ]);
        if (! in_array(strtolower(pathinfo($data['name'], PATHINFO_EXTENSION)), ['sql', 'txt'], true)) {
            return response()->json(['message' => __('Choose the .sql file exported from the old system.')], 422);
        }
        // the answer to the last piece was lost on the way: the file is already here
        $doneKey = 'import-upload:'.$tenant->id.':'.$data['upload'];
        if ($id = Cache::get($doneKey)) {
            return $this->done($tenant, (int) $id);
        }

        $dir = storage_path('app/private/imports/'.$tenant->id);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $part = $dir.'/'.$data['upload'].'.part';
        $offset = (int) $data['offset'];
        $size = (int) $data['size'];
        if ($offset === 0) {
            foreach (glob($dir.'/*.part') ?: [] as $left) {   // uploads somebody gave up
                if (filemtime($left) < time() - 86400) {
                    @unlink($left);
                }
            }
        }

        $out = fopen($part, 'c+b');
        flock($out, LOCK_EX);
        $have = fstat($out)['size'];
        if ($offset > $have) {
            fclose($out);

            return response()->json(['received' => $have], 409);   // go on from here
        }
        ftruncate($out, $offset);   // a piece that comes a second time takes the place of the first
        fseek($out, $offset);
        $written = stream_copy_to_stream($in = fopen($request->file('piece')->getRealPath(), 'rb'), $out);
        fclose($in);
        fflush($out);
        fclose($out);
        $received = $offset + (int) $written;

        if ($written !== $request->file('piece')->getSize() || $received > $size) {
            return response()->json(['message' => __('The file could not be saved on the server.')], 500);
        }
        if ($received < $size) {
            return response()->json(['received' => $received]);
        }

        $path = $dir.'/'.now()->format('Ymd-His').'-'.preg_replace('/[^A-Za-z0-9._-]+/', '_', basename($data['name']));
        rename($part, $path);
        $record = TenantImport::query()->create([
            'tenant_id' => $tenant->id,
            'file_name' => $data['name'],
            'file_path' => $path,
            'file_hash' => hash_file('sha256', $path),
            'file_size' => $size,
            'status' => 'uploaded',
            'started_by' => $request->user()->id,
        ]);
        Cache::put($doneKey, $record->id, 3600);
        Cache::put("import:{$record->id}:progress", __('The file is here. It will be read and checked in a moment…'), 7200);
        PrecheckLegacyImport::dispatch($record->id);

        return $this->done($tenant, $record->id);
    }

    private function done(Tenant $tenant, int $id): JsonResponse
    {
        return response()->json(['url' => route('admin.import', ['tenant' => $tenant, 'import' => $id])]);
    }
}
