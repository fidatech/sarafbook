<?php

namespace App\Livewire\Admin;

use App\Models\Central\Ticket;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Support requests from the clients; the ones waiting for us come first. */
#[Layout('layouts::admin')]
class Tickets extends Component
{
    #[Url(except: 'open')]
    public string $status = 'open';

    public function render()
    {
        $counts = Ticket::query()->selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status');

        return view('livewire.admin.tickets', [
            'rows' => Ticket::query()->with('tenant')->withCount('messages')
                ->when($this->status !== 'all', fn ($w) => $w->where('status', $this->status))
                ->orderByRaw("priority = 'urgent' desc")->latest('last_message_at')->limit(200)->get(),
            'counts' => $counts,
        ])->title(__('Support tickets'))->layoutData(['icon' => 'mail']);
    }
}
