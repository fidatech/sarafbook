<?php

namespace App\Livewire\Admin;

use App\Models\Central\Backup;
use App\Models\Tenant;
use App\Services\Central\Backups as BackupService;
use App\Support\Central\Settings;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

/** Copies of the clients' databases: made every night, or now; download, restore or delete them. */
#[Layout('layouts::admin')]
class Backups extends Component
{
    #[Url(except: '')]
    public string $tenant = '';

    public string $confirm = '';

    public ?int $restoring = null;

    public function backup(string $tenantId, BackupService $svc): void
    {
        try {
            $svc->create(Tenant::query()->findOrFail($tenantId));
            $this->dispatch('toast', message: __('Backup made.'));
        } catch (Throwable $e) {
            report($e);
            session()->flash('error', __('The backup failed: :e', ['e' => $e->getMessage()]));
        }
    }

    public function backupAll(BackupService $svc): void
    {
        $failed = collect($svc->nightly())->reject(fn ($r) => $r === 'ok');
        $failed->isEmpty() ? $this->dispatch('toast', message: __('Every client is backed up.')) : session()->flash('error', __('Some backups failed: :list', ['list' => $failed->keys()->implode(', ')]));
    }

    public function restore(BackupService $svc): void
    {
        $b = Backup::query()->with('tenant')->findOrFail($this->restoring);
        if ($this->confirm !== $b->tenant_id) {
            $this->addError('confirm', __('Type the client id to confirm.'));

            return;
        }
        try {
            $safety = $svc->restore($b);
            session()->flash('ok', __('Restored. The data as it was before is kept as :file.', ['file' => basename($safety->file)]));
        } catch (Throwable $e) {
            report($e);
            session()->flash('error', __('The restore failed: :e', ['e' => $e->getMessage()]));
        }
        $this->reset('restoring', 'confirm');
    }

    public function remove(int $id, BackupService $svc): void
    {
        $svc->delete(Backup::query()->findOrFail($id));
    }

    public function render()
    {
        $rows = Backup::query()->with('tenant')->when($this->tenant !== '', fn ($w) => $w->where('tenant_id', $this->tenant))->latest('id')->limit(200)->get();
        $last = Backup::query()->selectRaw('tenant_id, MAX(created_at) last, COUNT(*) n, SUM(size) size')->groupBy('tenant_id')->get()->keyBy('tenant_id');
        $disk = @disk_free_space(storage_path());

        return view('livewire.admin.backups', [
            'rows' => $rows, 'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name']), 'last' => $last,
            'total' => (int) Backup::query()->sum('size'), 'free' => $disk ?: null, 'keep' => Settings::get('backup_keep'),
        ])->title(__('Backups'))->layoutData(['icon' => 'upload']);
    }
}
