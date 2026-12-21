<div class="space-y-3">
    <x-slot:actions>
        @can('exchanges.create')
            <a href="{{ route('exchanges.create') }}" wire:navigate class="btn-brand h-10">{!! icon('plus') !!} <span class="hidden sm:inline">{{ __('New exchange') }}</span></a>
        @endcan
    </x-slot:actions>
    <div class="flex flex-wrap gap-2 items-center">
        <x-date-input model="date" live class="w-auto" />
        <span class="chip bg-chip text-muted h-8 px-3">{{ __(':n exchanges', ['n' => $count]) }}</span>
        @if ($profit !== null)
            <span class="chip bg-white border border-line h-8 px-3">{{ __('Profit') }}: <x-amount :value="$profit" currency="USD" /></span>
        @endif
    </div>
    <div class="card overflow-hidden" wire:loading.class="opacity-60">
        @forelse ($exchanges as $ex)
            <div class="row-link" wire:key="ex-{{ $ex->id }}">
                <x-tone-icon icon="exchange" tone="brand" />
                <div class="flex-1 min-w-0">
                    <div class="font-bold text-[14px] truncate">
                        <span class="num text-credit">{{ money($ex->buy_amount) }} {{ $ex->buyCurrency->code }}</span>
                        <span class="text-muted">→</span>
                        <span class="num text-debit">{{ money($ex->sell_amount) }} {{ $ex->sellCurrency->code }}</span>
                    </div>
                    <div class="text-[12.5px] text-muted truncate">
                        #{{ $ex->number }} · {{ $ex->account?->name ?? __('Walk-in customer') }} · {{ $ex->settlement === 'account' ? __('Account') : __('Cash') }}@if ($ex->rate) · <span class="num">@ {{ money($ex->rate, 4) }}</span>@endif
                    </div>
                </div>
                <div class="text-end shrink-0">
                    @if ($profit !== null && $ex->profit_usd !== null)<x-amount :value="$ex->profit_usd" currency="$" class="text-[13px]" />@endif
                    <div class="text-[11.5px] text-muted num">{{ $ex->posted_at->cal(true) }}</div>
                </div>
                @if (! $ex->legacy_exchange_id && auth()->user()->can('exchanges.void'))
                    <button type="button" wire:click="void({{ $ex->id }})" wire:confirm="{{ __('Delete exchange #:n?', ['n' => $ex->number]) }}" class="w-9 h-9 rounded-lg text-muted hover:text-debit hover:bg-debit-soft flex items-center justify-center">{!! icon('trash', 'w-4 h-4') !!}</button>
                @endif
            </div>
        @empty
            <div class="px-4 py-12 text-center text-muted">{{ __('No exchanges.') }}</div>
        @endforelse
    </div>
    <div class="flex justify-end">{{ $exchanges->onEachSide(1)->links('components.pager') }}</div>
</div>
