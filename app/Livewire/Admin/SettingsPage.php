<?php

namespace App\Livewire\Admin;

use App\Models\Central\AdminLog;
use App\Support\Central\Settings;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Our company details on invoices and receipts, support contacts, and the defaults of the service. */
#[Layout('layouts::admin')]
class SettingsPage extends Component
{
    public array $s = [];

    public function mount(): void
    {
        $this->s = Settings::all();
    }

    public function save(): void
    {
        $this->validate([
            's.company_name' => 'required|string|max:150', 's.company_phone' => 'nullable|string|max:60', 's.company_email' => 'nullable|email|max:150',
            's.company_address' => 'nullable|string|max:300', 's.support_whatsapp' => 'nullable|string|max:40', 's.bank_details' => 'nullable|string|max:1000',
            's.invoice_note' => 'nullable|string|max:500', 's.invoice_due_days' => 'required|integer|min:0|max:120', 's.trial_days' => 'required|integer|min:0|max:365',
            's.renewal_warning_days' => 'required|integer|min:1|max:120', 's.backup_keep' => 'required|integer|min:1|max:60',
        ]);
        Settings::put(array_intersect_key($this->s, Settings::DEFAULTS));
        AdminLog::record('settings.updated');
        $this->dispatch('toast', message: __('Saved.'));
    }

    public function render()
    {
        return view('livewire.admin.settings')->title(__('Settings'))->layoutData(['icon' => 'gear']);
    }
}
