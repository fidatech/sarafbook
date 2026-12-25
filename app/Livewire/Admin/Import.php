<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Admin\ImportController;
use App\Jobs\RunLegacyImport;
use App\Models\Tenant;
use App\Models\TenantImport;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Old-system import: upload the SQL file (in pieces, see importUpload in app.js), read the pre-check,
 * confirm currencies and rates, start the import and watch it reconcile.
 */
#[Layout('layouts::admin')]
class Import extends Component
{
    public Tenant $tenant;

    #[Url]
    public ?int $import = null;

    /** @var array<int,string> old currency id => ISO code */
    public array $codes = [];

    /** @var array<int,string> old currency id => units per USD */
    public array $rates = [];

    public string $confirmId = '';

    public function mount(Tenant $tenant): void
    {
        $this->tenant = $tenant;
        $this->fillCurrencies($this->record());
    }

    /** The currencies found by the check, once it is done (it runs in the background while this page waits). */
    private function fillCurrencies(?TenantImport $rec): void
    {
        if ($rec && $this->codes === []) {
            foreach ($rec->precheck['currencies'] ?? [] as $c) {
                $this->codes[$c['legacy_id']] = (string) ($c['code'] ?? '');
                $this->rates[$c['legacy_id']] = (string) ($c['rate_ok'] ? $c['rate'] : ($c['suggested_rate'] ?? ''));
            }
        }
    }

    private function record(): ?TenantImport
    {
        return $this->import ? TenantImport::query()->where('tenant_id', $this->tenant->id)->find($this->import) : null;
    }

    public function start(): void
    {
        $rec = $this->record();
        abort_unless($rec && $rec->status === 'checked', 422);
        if ($this->confirmId !== $this->tenant->id) {
            $this->addError('confirmId', __('Type the client id to confirm.'));

            return;
        }
        $codes = [];
        $rates = [];
        foreach ($rec->precheck['currencies'] ?? [] as $c) {
            $code = strtoupper(trim($this->codes[$c['legacy_id']] ?? ''));
            if (! preg_match('/^[A-Z]{3}$/', $code)) {
                $this->addError('codes.'.$c['legacy_id'], __('Three-letter ISO code, e.g. USD.'));

                return;
            }
            $codes[$c['legacy_id']] = $code;
            $r = parse_amount($this->rates[$c['legacy_id']] ?? '');
            if ($r !== '' && bccomp($r, '0', 8) > 0 && ! isset($rates[$code])) {
                $rates[$code] = $r;
            }
        }
        $rec->update(['options' => ['currency_codes' => $codes, 'rates' => $rates], 'status' => 'queued']);
        Cache::put("import:{$rec->id}:progress", __('Waiting for the import worker…'), 7200);
        RunLegacyImport::dispatch($rec->id);
    }

    public function render()
    {
        $rec = $this->record();
        $this->fillCurrencies($rec);

        return view('livewire.admin.import', [
            'rec' => $rec,
            'progress' => $rec ? Cache::get("import:{$rec->id}:progress") : null,
            'maxUpload' => ImportController::MAX_MB.' MB',
            'maxBytes' => ImportController::MAX_MB * 1048576,
            'piece' => ImportController::PIECE,
        ])->title(__('Import old system').' · '.$this->tenant->name)->layoutData(['back' => route('admin.clients.show', $this->tenant)]);
    }
}
