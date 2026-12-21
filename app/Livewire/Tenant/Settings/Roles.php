<?php

namespace App\Livewire\Tenant\Settings;

use App\Services\Tenancy\TenantSetup;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class Roles extends Component
{
    public ?int $roleId = null;

    /** @var list<string> */
    public array $perms = [];

    public string $newRole = '';

    public function mount(): void
    {
        $this->select(Role::query()->where('name', '!=', 'Owner')->orderBy('id')->value('id'));
    }

    public function select(?int $id): void
    {
        $this->roleId = $id;
        $this->perms = $id ? Role::query()->findOrFail($id)->permissions->pluck('name')->all() : [];
    }

    public function save(): void
    {
        $role = Role::query()->findOrFail($this->roleId);
        abort_if($role->name === 'Owner', 422);
        $role->syncPermissions(array_values(array_intersect($this->perms, TenantSetup::PERMISSIONS)));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        activity('roles')->performedOn($role)->withProperties(['permissions' => $this->perms])->log('role permissions updated');
        $this->dispatch('toast', message: __('Saved.'));
    }

    public function create(): void
    {
        $this->validate(['newRole' => ['required', 'string', 'max:40', Rule::unique('roles', 'name')]]);
        $role = Role::query()->create(['name' => $this->newRole, 'guard_name' => 'web']);
        $this->newRole = '';
        $this->select($role->id);
    }

    public function delete(): void
    {
        $role = Role::query()->findOrFail($this->roleId);
        abort_if(in_array($role->name, ['Owner', 'Manager', 'Cashier', 'Viewer'], true), 422);
        if ($role->users()->exists()) {
            $this->addError('newRole', __('This role still has users. Give them another role first.'));

            return;
        }
        $role->delete();
        $this->mount();
    }

    public function render()
    {
        $groups = collect(TenantSetup::PERMISSIONS)->groupBy(fn ($p) => explode('.', $p)[0]);

        return view('livewire.tenant.settings.roles', [
            'roles' => Role::query()->withCount('users')->orderBy('id')->get(),
            'groups' => $groups,
            'role' => $this->roleId ? Role::query()->find($this->roleId) : null,
        ])->title(__('Roles & permissions'))->layoutData(['back' => route('administration')]);
    }
}
