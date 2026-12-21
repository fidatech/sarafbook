<?php

namespace App\Livewire\Admin;

use App\Models\Central\AdminLog;
use App\Models\Central\Ticket;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** One support conversation: answer the client, close or reopen it. */
#[Layout('layouts::admin')]
class TicketShow extends Component
{
    public Ticket $ticket;

    public string $reply = '';

    public bool $close = false;

    public function send(): void
    {
        $this->validate(['reply' => 'required|string|max:5000']);
        $this->ticket->messages()->create(['side' => 'support', 'author' => auth()->user()->name, 'body' => $this->reply]);
        $this->ticket->update(['status' => $this->close ? 'closed' : 'answered', 'last_message_at' => now()]);
        AdminLog::record('ticket.answered', $this->ticket->number, $this->ticket->tenant_id);
        $this->reset('reply', 'close');
        $this->dispatch('toast', message: __('Answer sent. The client sees it in their Support page.'));
    }

    public function setStatus(string $status): void
    {
        abort_unless(in_array($status, ['open', 'closed'], true), 422);
        $this->ticket->update(['status' => $status]);
        AdminLog::record('ticket.'.$status, $this->ticket->number, $this->ticket->tenant_id);
    }

    public function setPriority(string $p): void
    {
        abort_unless(in_array($p, ['normal', 'urgent'], true), 422);
        $this->ticket->update(['priority' => $p]);
    }

    public function render()
    {
        $this->ticket->load('tenant.domains', 'messages');

        return view('livewire.admin.ticket-show')->title($this->ticket->subject)
            ->layoutData(['back' => route('admin.tickets'), 'backLabel' => __('Support tickets'), 'icon' => 'mail']);
    }
}
