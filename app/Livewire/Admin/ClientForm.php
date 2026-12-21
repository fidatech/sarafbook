<?php

namespace App\Livewire\Admin;

use App\Models\Central\AdminLog;
use App\Models\Central\Seller;
use App\Models\Plan;
use App\Models\User;
use App\Services\Tenancy\ClientCreator;
use App\Support\Central\Settings;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

/** New client: creates its own database, the standard accounts/roles/currencies, the owner user and a trial. */
#[Layout('layouts::admin')]
class ClientForm extends Component
{
    public string $id = '';

    public string $name = '';

    public string $domain = '';

    public string $locale = 'fa';

    public ?string $planId = null;

    public int $trialDays = 14;

    public function mount(): void
    {
        $this->trialDays = (int) Settings::get('trial_days');
    }

    public string $ownerName = '';

    public string $ownerEmail = '';

    public string $ownerPassword = '';

    public string $ownerPhone = '';

    public string $province = '';

    public ?string $sellerId = null;

    public function updatedId(): void
    {
        $this->id = strtolower(preg_replace('/[^a-z0-9]+/i', '', $this->id));
        if ($this->id && ($base = config('atlas.client_domain'))) {
            $this->domain = $this->id.'.'.$base;
        }
    }

    public function save()
    {
        $this->validate([
            'id' => ['required', 'alpha_num', 'min:2', 'max:30', Rule::unique('tenants', 'id')],
            'name' => 'required|string|max:150',
            'domain' => ['required', 'string', 'max:190', Rule::unique('domains', 'domain')],
            'locale' => 'required|in:ps,fa,en',
            'planId' => 'nullable|exists:plans,id',
            'trialDays' => 'required|integer|min:0|max:365',
            'ownerName' => 'required|string|max:100',
            'ownerEmail' => 'required|email|max:150',
            'ownerPassword' => 'required|string|min:8',
            'ownerPhone' => 'nullable|string|max:40',
            'province' => 'nullable|string|max:100',
            'sellerId' => 'nullable|exists:sellers,id',
        ]);

        try {
            $tenant = app(ClientCreator::class)->create([
                'id' => $this->id, 'name' => $this->name, 'domain' => $this->domain, 'locale' => $this->locale,
                'plan_id' => $this->planId ?: null, 'trial_days' => $this->trialDays,
                'owner_name' => $this->ownerName, 'owner_email' => $this->ownerEmail, 'owner_password' => $this->ownerPassword,
                'owner_phone' => $this->ownerPhone ?: null, 'province' => $this->province ?: null, 'seller_id' => $this->sellerId ?: null,
            ]);
            AdminLog::record('client.created', $this->name, $tenant->id);
        } catch (Throwable $e) {
            report($e);
            $this->addError('id', __('The client could not be created: :e', ['e' => $e->getMessage()]));

            return null;
        }

        session()->flash('ok', __('Client created.'));

        return $this->redirectRoute('admin.clients.show', $tenant, navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.client-form', ['plans' => Plan::query()->where('is_active', true)->get(), 'sellers' => Seller::query()->where('is_active', true)->orderBy('name')->get()])
            ->title(__('New client'))->layoutData(['back' => route('admin.tenants'), 'backLabel' => __('Clients'), 'icon' => 'building']);
    }
}
