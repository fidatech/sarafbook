<?php

namespace App\Livewire\Tenant\Settings;

use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class Users extends Component
{
    public ?int $editing = null;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $role = 'Cashier';

    public string $password = '';

    public bool $is_active = true;

    public function edit(?int $id = null): void
    {
        $this->resetValidation();
        $this->editing = $id ?? 0;
        $u = $id ? User::query()->findOrFail($id) : null;
        $this->name = (string) $u?->name;
        $this->email = (string) $u?->email;
        $this->phone = (string) $u?->phone;
        $this->role = $u?->getRoleNames()->first() ?? 'Cashier';
        $this->is_active = $u?->is_active ?? true;
        $this->password = '';
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->editing ?: null)],
            'phone' => 'nullable|string|max:50',
            'role' => ['required', Rule::exists('roles', 'name')],
            'password' => [$this->editing ? 'nullable' : 'required', 'string', 'min:8'],
            'is_active' => 'boolean',
        ]);
        $me = auth()->user();
        if ($this->editing === $me->id && (! $data['is_active'] || ($me->hasRole('Owner') && $data['role'] !== 'Owner'))) {
            $this->addError('role', __('You cannot disable yourself or remove your own Owner role.'));

            return;
        }

        $user = $this->editing ? User::query()->findOrFail($this->editing) : new User;
        $user->fill(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?: null, 'is_active' => $data['is_active']]);
        if ($data['password']) {
            $user->password = $data['password'];
        }
        $user->save();
        $user->syncRoles([$data['role']]);
        activity('users')->performedOn($user)->withProperties(['role' => $data['role'], 'active' => $data['is_active']])->log($this->editing ? 'user updated' : 'user created');

        $this->editing = null;
        $this->dispatch('toast', message: __('Saved.'));
    }

    public function render()
    {
        return view('livewire.tenant.settings.users', [
            'users' => User::query()->with('roles')->orderByDesc('is_active')->orderBy('name')->get(),
            'roles' => Role::query()->orderBy('id')->pluck('name'),
        ])->title(__('Users'))->layoutData(['back' => route('administration')]);
    }
}
