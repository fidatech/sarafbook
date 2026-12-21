<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantImport;
use App\Services\LegacyImport\LegacyImportRunner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Step 1 of an import: receive the SQL file, load it into staging and pre-check it.
 * (A plain form post, not Livewire: dumps are tens of megabytes.)
 */
class ImportController extends Controller
{
    public function upload(Request $request, Tenant $tenant, LegacyImportRunner $runner): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:512000']]);
        $file = $request->file('file');
        if (! in_array(strtolower($file->getClientOriginalExtension()), ['sql', 'txt'], true)) {
            return back()->withErrors(['file' => __('Choose the .sql file exported from the old system.')]);
        }

        @set_time_limit(600);
        $dir = storage_path('app/private/imports/'.$tenant->id);
        @mkdir($dir, 0775, true);
        $name = now()->format('Ymd-His').'-'.preg_replace('/[^A-Za-z0-9._-]+/', '_', $file->getClientOriginalName());
        $file->move($dir, $name);
        $path = $dir.'/'.$name;

        $record = TenantImport::query()->create([
            'tenant_id' => $tenant->id,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_hash' => hash_file('sha256', $path),
            'file_size' => filesize($path) ?: 0,
            'status' => 'uploaded',
            'started_by' => $request->user()->id,
        ]);

        try {
            $record->update(['precheck' => $runner->precheck($path), 'status' => 'checked']);
        } catch (Throwable $e) {
            $record->update(['status' => 'failed', 'error' => __('The file could not be read: :e', ['e' => $e->getMessage()])]);
        }

        return redirect()->route('admin.import', ['tenant' => $tenant, 'import' => $record->id]);
    }
}
