<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Central\AdminLog;
use App\Models\Central\Backup;
use App\Models\Central\Invoice;
use App\Models\Central\Payment;
use App\Models\Tenant;
use App\Support\Central\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Printable invoices and receipts, backup downloads, and opening a client's system as its owner. */
class DocumentController extends Controller
{
    public function invoice(Invoice $invoice): View
    {
        return view('admin.paper', ['kind' => 'invoice', 'doc' => $invoice->load('tenant.domains', 'payments'), 'co' => Settings::all()]);
    }

    public function receipt(Payment $payment): View
    {
        return view('admin.paper', ['kind' => 'receipt', 'doc' => $payment->load('tenant.domains', 'invoice'), 'co' => Settings::all()]);
    }

    public function backup(Backup $backup): BinaryFileResponse
    {
        abort_unless(is_file($backup->path()), 404);
        AdminLog::record('backup.downloaded', $backup->file, $backup->tenant_id);

        return response()->download($backup->path(), basename($backup->file));
    }

    /** A one-minute, one-use token; the client domain exchanges it for a session as the owner. */
    public function enter(Tenant $tenant): RedirectResponse
    {
        $token = Str::random(48);
        Cache::put('enter:'.$token, ['tenant' => $tenant->id, 'by' => auth()->user()->name], 60);
        AdminLog::record('client.entered', null, $tenant->id);

        return redirect()->away($tenant->url('/enter/'.$token));
    }
}
