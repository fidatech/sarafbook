<div class="space-y-4">
    <div class="flex gap-1.5 overflow-x-auto pb-1">
        @foreach (['open' => __('Waiting for us'), 'answered' => __('Answered'), 'closed' => __('Closed'), 'all' => __('All')] as $k => $l)
            <button type="button" wire:click="$set('status', '{{ $k }}')" class="chip h-9 px-3.5 text-[13px] whitespace-nowrap {{ $status === $k ? 'bg-brand text-white' : 'bg-white border border-line text-ink' }}">{{ $l }} <span class="num opacity-70">{{ $k === 'all' ? $counts->sum() : ($counts[$k] ?? 0) }}</span></button>
        @endforeach
    </div>
    <div class="card">
        @forelse ($rows as $t)
            <a href="{{ route('admin.tickets.show', $t) }}" wire:navigate class="row-link py-3">
                <x-tone-icon icon="mail" :tone="$t->status === 'open' ? 'debit' : 'brand'" size="w-10 h-10" />
                <span class="flex-1 min-w-0">
                    <span class="block font-bold truncate">{{ $t->subject }}</span>
                    <span class="block text-[12.5px] text-muted truncate">{{ $t->tenant?->name }} · {{ $t->opened_by }} · <span class="num">{{ $t->number }}</span> · {{ $t->messages_count }} {{ __('messages') }}</span>
                </span>
                @if ($t->priority === 'urgent')<span class="chip bg-debit-soft text-debit-ink">{{ __('Urgent') }}</span>@endif
                <x-admin.state :state="$t->status" />
                <span class="hidden sm:block text-[12px] text-muted w-28 text-end">{{ $t->last_message_at?->diffForHumans() }}</span>
            </a>
        @empty
            <div class="p-10 text-center text-muted">{{ __('No ticket here.') }}</div>
        @endforelse
    </div>
</div>
