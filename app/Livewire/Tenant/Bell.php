<?php

namespace App\Livewire\Tenant;

use App\Notifications\LedgerActivity;
use Livewire\Component;

/**
 * The bell in the top bar. Checks for new notifications once a minute while the tab is visible
 * (a few hundred bytes per check), and shows the latest ones in a drop-down.
 */
class Bell extends Component
{
    public int $seen = -1;

    public function markAllRead(): void
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);
    }

    public function open(string $id): mixed
    {
        $n = auth()->user()->notifications()->whereKey($id)->first();
        $n?->markAsRead();

        return $this->redirect($n?->data['url'] ?? route('notifications'), navigate: true);
    }

    public function render()
    {
        $user = auth()->user();
        $unread = $user->unreadNotifications()->count();
        $latest = $user->notifications()->latest()->limit(6)->get()
            ->map(fn ($n) => LedgerActivity::render($n->data) + ['id' => $n->id, 'read' => (bool) $n->read_at, 'at' => $n->created_at]);

        // A soft chime-free vibration on phones when something new arrives.
        if ($this->seen >= 0 && $unread > $this->seen) {
            $this->dispatch('atlas-new-notification', count: $unread);
        }
        $this->seen = $unread;

        return view('livewire.tenant.bell', compact('unread', 'latest'));
    }
}
