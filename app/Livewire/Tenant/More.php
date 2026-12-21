<?php

namespace App\Livewire\Tenant;

use App\Support\Nav;
use Livewire\Component;

/** Phone "More" tab: every menu item the user may open, plus profile, language and sign-out. */
class More extends Component
{
    public function render()
    {
        return view('livewire.tenant.more', ['items' => array_values(array_filter(Nav::main(), [Nav::class, 'allowed']))])->title(__('More'));
    }
}
