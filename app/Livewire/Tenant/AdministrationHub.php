<?php

namespace App\Livewire\Tenant;

use App\Models\Currency;
use App\Models\User;
use App\Support\Lookups;
use App\Support\Nav;
use Livewire\Component;
use Spatie\Permission\Models\Role;

/** Administration page: big cards for company, currencies, users, roles, grades, activity log and the user's profile. */
class AdministrationHub extends Component
{
    public function mount(): void
    {
        abort_unless(Nav::canAdminister(), 403);
    }

    public function render()
    {
        $groups = collect(Nav::administration())
            ->map(fn ($g) => ['items' => array_values(array_filter($g['items'], [Nav::class, 'allowed']))] + $g)
            ->filter(fn ($g) => $g['items'])->values();
        $wanted = $groups->flatMap(fn ($g) => array_column($g['items'], 'figure'))->filter()->all();
        $f = [];
        if (in_array('currencies', $wanted)) {
            $f['currencies'] = [number_format(Currency::query()->where('is_active', true)->count()), __('currencies in use')];
        }
        if (in_array('users', $wanted)) {
            $f['users'] = [number_format(User::query()->where('is_active', true)->count()), __('active users')];
        }
        if (in_array('roles', $wanted)) {
            $f['roles'] = [number_format(Role::query()->count()), __('roles')];
        }
        if (in_array('grades', $wanted)) {
            $f['grades'] = [number_format(Lookups::grades()->count()), __('grades')];
        }

        return view('livewire.tenant.hub', [
            'groups' => $groups,
            'figures' => $f,
            'stats' => [],
            'intro' => __('Settings of your company and the people who use the system.'),
        ])->title(__('Administration'));
    }
}
