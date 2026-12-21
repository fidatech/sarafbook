<div wire:poll.60s.visible class="relative" x-data="{ open: false }" @keydown.escape.window="open = false"
     x-on:atlas-new-notification.window="navigator.vibrate && navigator.vibrate(60)">
    <button type="button" class="icon-btn w-10 h-10 relative" @click="open = !open" aria-label="{{ __('Notifications') }}">
        {!! icon('bell') !!}
        @if ($unread)
            <span class="absolute -top-1 -end-1 min-w-[19px] h-[19px] px-1 rounded-full bg-debit text-white text-[11px] font-extrabold flex items-center justify-center num ring-2 ring-page">{{ $unread > 99 ? '99+' : $unread }}</span>
        @endif
    </button>
    <div x-cloak x-show="open" x-transition.origin.top @click.outside="open = false"
         class="absolute end-0 mt-2 w-[min(360px,calc(100vw-24px))] card shadow-[0_12px_32px_rgba(20,36,43,.16)] overflow-hidden z-50">
        <div class="flex items-center justify-between px-4 py-3 border-b border-divider">
            <span class="font-extrabold">{{ __('Notifications') }}</span>
            @if ($unread)
                <button type="button" wire:click="markAllRead" class="text-[13px] font-semibold text-brand">{{ __('Mark all read') }}</button>
            @endif
        </div>
        @forelse ($latest as $n)
            <button type="button" wire:click="open('{{ $n['id'] }}')" class="w-full text-start flex gap-3 px-4 py-3 border-b border-divider hover:bg-[#F8FAFB] {{ $n['read'] ? '' : 'bg-brand-soft/40' }}">
                <x-tone-icon :icon="$n['icon']" :tone="$n['tone']" />
                <span class="flex-1 min-w-0">
                    <span class="block text-[13.5px] font-bold leading-snug">{{ $n['title'] }}</span>
                    @if ($n['body'])<span class="block text-[12.5px] text-muted truncate">{{ $n['body'] }}</span>@endif
                    <span class="block text-[11.5px] text-muted mt-0.5">{{ $n['at']->diffForHumans() }}</span>
                </span>
                @unless ($n['read'])<span class="w-2 h-2 rounded-full bg-debit mt-1.5 shrink-0"></span>@endunless
            </button>
        @empty
            <div class="px-4 py-8 text-center text-muted text-[13.5px]">{{ __('No notifications yet.') }}</div>
        @endforelse
        <a href="{{ route('notifications') }}" wire:navigate class="block text-center py-3 text-[13.5px] font-bold text-brand hover:bg-[#F8FAFB]">{{ __('See all') }}</a>
    </div>
</div>
