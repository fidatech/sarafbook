<?php

namespace App\Livewire\Tenant;

use App\Notifications\LedgerActivity;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Notifications extends Component
{
    use WithPagination;

    #[Url(except: false)]
    public bool $unread = false;

    public function markAllRead(): void
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);
    }

    public function open(string $id)
    {
        $n = auth()->user()->notifications()->whereKey($id)->firstOrFail();
        $n->markAsRead();

        return $this->redirect($n->data['url'] ?? route('notifications'), navigate: true);
    }

    public function render()
    {
        $items = auth()->user()->notifications()->when($this->unread, fn ($q) => $q->whereNull('read_at'))->latest()->paginate(30);

        return view('livewire.tenant.notifications', [
            'items' => $items,
            'rendered' => $items->getCollection()->map(fn ($n) => LedgerActivity::render($n->data) + ['id' => $n->id, 'read' => (bool) $n->read_at, 'at' => $n->created_at]),
            'unreadCount' => auth()->user()->unreadNotifications()->count(),
        ])->title(__('Notifications'));
    }
}
