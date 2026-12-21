<?php

namespace App\Livewire\Tenant;

use App\Models\Central\Ticket;
use App\Support\Central\Settings;
use Livewire\Attributes\Url;
use Livewire\Component;

/** The client asks Fida Technologies for help, and reads the answers. Tickets live in the central database. */
class Support extends Component
{
    #[Url(except: '')]
    public string $open = '';

    public bool $showForm = false;

    public string $subject = '';

    public string $body = '';

    public bool $urgent = false;

    public string $reply = '';

    private function mine()
    {
        return Ticket::query()->where('tenant_id', tenant('id'));
    }

    public function create(): void
    {
        $this->validate(['subject' => 'required|string|max:200', 'body' => 'required|string|max:5000']);
        $u = auth()->user();
        $t = Ticket::query()->create([
            'tenant_id' => tenant('id'), 'number' => Ticket::nextNumber(), 'subject' => $this->subject, 'status' => 'open',
            'priority' => $this->urgent ? 'urgent' : 'normal', 'opened_by' => $u->name, 'opened_email' => $u->email, 'last_message_at' => now(),
        ]);
        $t->messages()->create(['side' => 'client', 'author' => $u->name, 'body' => $this->body]);
        $this->reset('showForm', 'subject', 'body', 'urgent');
        $this->open = (string) $t->id;
        $this->dispatch('toast', message: __('Sent. Fida support will answer here.'));
    }

    public function send(): void
    {
        $this->validate(['reply' => 'required|string|max:5000']);
        $t = $this->mine()->findOrFail($this->open);
        $t->messages()->create(['side' => 'client', 'author' => auth()->user()->name, 'body' => $this->reply]);
        $t->update(['status' => 'open', 'last_message_at' => now()]);
        $this->reset('reply');
    }

    public function render()
    {
        return view('livewire.tenant.support', [
            'tickets' => $this->mine()->latest('last_message_at')->get(),
            'ticket' => $this->open ? $this->mine()->with('messages')->find($this->open) : null,
            'whatsapp' => Settings::get('support_whatsapp'),
        ])->title(__('Support'))->layoutData(['back' => route('administration')]);
    }
}
