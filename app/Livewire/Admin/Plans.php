<?php

namespace App\Livewire\Admin;

use App\Models\Plan;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::admin')]
class Plans extends Component
{
    public ?int $editing = null;

    public string $name = '';

    public string $price = '';

    public string $currency = 'USD';

    public string $period = 'year';

    public string $max_users = '';

    public function edit(?int $id = null): void
    {
        $this->editing = $id ?? 0;
        $p = $id ? Plan::query()->findOrFail($id) : null;
        $this->name = (string) $p?->name;
        $this->price = $p ? (string) $p->price : '';
        $this->currency = $p?->currency ?? 'USD';
        $this->period = $p?->period ?? 'year';
        $this->max_users = (string) ($p?->max_users ?? '');
    }

    public function save(): void
    {
        $data = $this->validate(['name' => 'required|string|max:100', 'price' => 'required|numeric|min:0', 'currency' => 'required|size:3',
            'period' => 'required|in:month,year', 'max_users' => 'nullable|integer|min:1']);
        $data['max_users'] = $data['max_users'] ?: null;
        Plan::query()->updateOrCreate(['id' => $this->editing ?: null], $data);
        $this->editing = null;
    }

    public function toggle(int $id): void
    {
        $p = Plan::query()->findOrFail($id);
        $p->update(['is_active' => ! $p->is_active]);
    }

    public function render()
    {
        return view('livewire.admin.plans', ['plans' => Plan::query()->withCount('subscriptions')->get()])->title(__('Plans'))->layoutData(['icon' => 'receipt']);
    }
}
