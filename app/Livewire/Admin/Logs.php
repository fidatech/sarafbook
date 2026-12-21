<?php

namespace App\Livewire\Admin;

use App\Models\Central\AdminLog;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Everything the staff did in the control panel. */
#[Layout('layouts::admin')]
class Logs extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $user = '';

    #[Url(except: '')]
    public string $q = '';

    public function updating(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $rows = AdminLog::query()->with('user')
            ->when($this->user !== '', fn ($w) => $w->where('user_id', $this->user))
            ->when($this->q !== '', fn ($w) => $w->where(fn ($w) => $w->where('action', 'like', "%{$this->q}%")->orWhere('description', 'like', "%{$this->q}%")->orWhere('tenant_id', 'like', "%{$this->q}%")))
            ->latest('id')->paginate(50);

        return view('livewire.admin.logs', ['rows' => $rows, 'users' => User::query()->orderBy('name')->get(['id', 'name'])])
            ->title(__('Activity log'))->layoutData(['icon' => 'journal']);
    }
}
