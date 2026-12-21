<?php

namespace App\Livewire\Admin;

use App\Models\Central\AdminLog;
use App\Models\User;
use App\Support\Central\Staff;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** The people of Fida Technologies who use the control panel, and their roles. */
#[Layout('layouts::admin')]
class StaffPage extends Component
{
    public bool $showForm = false;

    public ?int $editing = null;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $role = 'support';

    public string $password = '';

    public bool $isActive = true;

    public function new(): void
    {
        $this->reset('editing', 'name', 'email', 'phone', 'password');
        $this->role = 'support';
        $this->isActive = true;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $u = User::query()->findOrFail($id);
        $this->fill(['editing' => $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => (string) $u->phone, 'role' => $u->staff_role ?: 'owner', 'isActive' => $u->is_active, 'password' => '']);
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate([
            'name' => 'required|string|max:100', 'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->editing)],
            'phone' => 'nullable|string|max:40', 'role' => ['required', Rule::in(array_keys(Staff::ROLES))],
            'password' => [$this->editing ? 'nullable' : 'required', 'string', 'min:8'],
        ]);
        if ($this->editing === auth()->id() && ($this->role !== 'owner' || ! $this->isActive)) {
            $this->addError('role', __('You cannot take your own owner role or switch yourself off.'));

            return;
        }
        $u = $this->editing ? User::query()->findOrFail($this->editing) : new User;
        $u->fill(['name' => $this->name, 'email' => strtolower($this->email), 'phone' => $this->phone ?: null, 'is_active' => $this->isActive]);
        $u->staff_role = $this->role;
        if ($this->password !== '') {
            $u->password = $this->password;
        }
        $u->save();
        AdminLog::record($this->editing ? 'staff.updated' : 'staff.created', $u->name.' · '.$this->role);
        $this->reset('showForm', 'editing', 'password');
        $this->dispatch('toast', message: __('Saved.'));
    }

    public function render()
    {
        return view('livewire.admin.staff', ['users' => User::query()->orderBy('name')->get(), 'roles' => Staff::ROLES, 'abilities' => Staff::ABILITIES])
            ->title(__('Staff'))->layoutData(['icon' => 'lock']);
    }
}
