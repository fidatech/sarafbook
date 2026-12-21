<?php

namespace App\Livewire\Admin;

use App\Models\Central\AdminLog;
use App\Models\Tenant;
use App\Support\Central\Staff;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Companies that registered themselves on the website. Their system is made at once (on trial);
 * here the staff call them, mark them contacted, or reject them (suspend the client).
 */
#[Layout('layouts::admin')]
class Signups extends Component
{
    #[Url(except: 'new')]
    public string $show = 'new';

    public function mark(string $id, string $review): void
    {
        abort_unless(Staff::allows(auth()->user(), 'clients.manage') && in_array($review, ['new', 'contacted', 'rejected'], true), 403);
        $t = Tenant::query()->findOrFail($id);
        $t->forceFill(['review' => $review] + ($review === 'rejected' ? ['status' => 'suspended'] : []))->save();
        AdminLog::record('signup.'.$review, $t->name, $t->id);
        $this->dispatch('toast', message: __('Saved.'));
    }

    public function render()
    {
        $q = Tenant::query()->with(['domains', 'subscription'])->whereNotNull('review');
        $counts = (clone $q)->selectRaw('review, COUNT(*) n')->groupBy('review')->pluck('n', 'review');

        return view('livewire.admin.signups', [
            'rows' => $q->when($this->show !== 'all', fn ($w) => $w->where('review', $this->show))->latest('created_at')->get(),
            'counts' => $counts,
            'canManage' => Staff::allows(auth()->user(), 'clients.manage'),
        ])->title(__('Website sign-ups'))->layoutData(['icon' => 'plus']);
    }
}
