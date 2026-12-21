<?php

namespace App\Livewire\Tenant\Entries;

use App\Models\Transaction;
use App\Services\Ledger\Posting;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Transactions: today's transactions in a table. The forms are dialogs of their own (Form: credit, debit,
 * transfer; Multi: many entries at once) that open in the browser, so this table is not rebuilt while someone types.
 */
class Create extends Component
{
    public ?array $last = null;

    /** A dialog saved something: list it, and offer its slip and WhatsApp message. */
    #[On('entry-saved')]
    public function saved(?array $last = null): void
    {
        $this->last = $last;
    }

    public function void(int $id, Posting $posting): void
    {
        abort_unless(auth()->user()->can('transactions.void'), 403);
        $tx = Transaction::query()->findOrFail($id);
        $posting->void($tx, 'deleted from transactions');
        $this->last = null;
        $this->dispatch('toast', message: __('Transaction #:n deleted.', ['n' => $tx->number]));
    }

    public function render()
    {
        $today = Transaction::query()->withSummary()->where('status', Transaction::POSTED)->where('posted_at', '>=', now()->startOfDay())
            ->orderByDesc('posted_at')->orderByDesc('id')->limit(100)->get();   // the newest hundred: the journal has the rest

        return view('livewire.tenant.entries.create', compact('today'))
            ->title(__('Transactions'))
            ->layoutData(['back' => route('dashboard')]);
    }
}
