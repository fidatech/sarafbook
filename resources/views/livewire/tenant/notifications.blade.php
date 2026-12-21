<div class="space-y-3 max-w-[760px]">
    <x-slot:actions>
        @if ($unreadCount)<button type="button" wire:click="markAllRead" class="btn-ghost h-10 hidden sm:inline-flex">{!! icon('check', 'w-4 h-4') !!} {{ __('Mark all read') }}</button>@endif
    </x-slot:actions>
    <div class="flex items-center justify-between gap-2">
        <div class="seg w-[280px]">
            <button type="button" wire:click="$set('unread', false)" class="seg-item" aria-pressed="{{ $unread ? 'false' : 'true' }}">{{ __('All') }}</button>
            <button type="button" wire:click="$set('unread', true)" class="seg-item" aria-pressed="{{ $unread ? 'true' : 'false' }}">{{ __('Unread') }} <span class="num ms-1">{{ $unreadCount }}</span></button>
        </div>
        <a href="{{ route('profile') }}#notify" wire:navigate class="text-[13px] font-bold text-brand">{{ __('Choose what to receive') }}</a>
    </div>
    <div class="card overflow-hidden">
        @forelse ($rendered as $n)
            <button type="button" wire:click="open('{{ $n['id'] }}')" class="w-full text-start flex gap-3 px-4 py-3 border-b border-divider last:border-b-0 hover:bg-[#F8FAFB] {{ $n['read'] ? '' : 'bg-brand-soft/40' }}">
                <x-tone-icon :icon="$n['icon']" :tone="$n['tone']" />
                <span class="flex-1 min-w-0">
                    <span class="block text-[14px] font-bold">{{ $n['title'] }}</span>
                    @if ($n['body'])<span class="block text-[13px] text-muted">{{ $n['body'] }}</span>@endif
                    <span class="block text-[12px] text-muted num">{{ $n['at']->cal(true) }} · {{ $n['at']->diffForHumans() }}</span>
                </span>
                @unless ($n['read'])<span class="w-2.5 h-2.5 rounded-full bg-debit mt-2 shrink-0"></span>@endunless
            </button>
        @empty
            <div class="px-4 py-14 text-center">
                <x-tone-icon icon="bell" tone="muted" class="mx-auto mb-3" size="w-12 h-12" />
                <div class="text-muted">{{ __('No notifications yet.') }}</div>
            </div>
        @endforelse
    </div>
    <div class="flex justify-end">{{ $items->onEachSide(1)->links('components.pager') }}</div>
</div>
