<?php

namespace App\Livewire\Admin;

use App\Models\Central\Seller;
use App\Models\Tenant;
use App\Support\Central\Staff;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Every client, with its plan, where its subscription stands and who sold it. */
#[Layout('layouts::admin')]
class Clients extends Component
{
    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $state = '';

    #[Url(except: '')]
    public string $seller = '';

    public function mount(): void
    {
        $this->q = (string) request('q', $this->q);
    }

    public function render()
    {
        $all = Tenant::query()->with(['domains', 'subscription.plan', 'seller'])
            ->when($this->q !== '', fn ($w) => $w->where(fn ($w) => $w->where('id', 'like', "%{$this->q}%")->orWhere('name', 'like', "%{$this->q}%")
                ->orWhere('owner_name', 'like', "%{$this->q}%")->orWhere('owner_phone', 'like', "%{$this->q}%")->orWhere('owner_email', 'like', "%{$this->q}%")))
            ->when($this->seller !== '', fn ($w) => $w->where('seller_id', $this->seller))
            ->orderBy('name')->get();
        $counts = $all->groupBy(fn ($t) => $t->state())->map->count();
        $rows = $this->state === '' ? $all : $all->filter(fn ($t) => $t->state() === $this->state);

        return view('livewire.admin.clients', [
            'tenants' => $rows->values(), 'counts' => $counts, 'total' => $all->count(),
            'sellers' => Seller::query()->orderBy('name')->get(['id', 'name']),
            'canManage' => Staff::allows(auth()->user(), 'clients.manage'),
        ])->title(__('Clients'))->layoutData(['icon' => 'building']);
    }
}
