<div class="max-w-[900px] space-y-3">
    <x-settings-tabs />
    <p class="text-[13px] text-muted">{{ __('Rates are units of each currency for 1 USD. They are used to show totals and exchange profit in USD; they do not change any balance.') }}</p>
    <div class="card overflow-hidden">
        @foreach ($currencies as $c)
            <div class="flex items-center gap-2.5 px-3.5 py-2.5 border-b border-divider last:border-b-0 {{ $c->is_active ? '' : 'opacity-55' }}" wire:key="c-{{ $c->id }}">
                @can('currencies.manage')
                    <div class="flex flex-col">
                        <button type="button" wire:click="move({{ $c->id }}, -1)" class="w-6 h-5 text-muted hover:text-ink text-[11px]" @disabled($c->is_base)>▲</button>
                        <button type="button" wire:click="move({{ $c->id }}, 1)" class="w-6 h-5 text-muted hover:text-ink text-[11px]" @disabled($c->is_base)>▼</button>
                    </div>
                @endcan
                <span class="w-12 h-10 rounded-xl {{ $c->is_base ? 'bg-brand text-white' : 'bg-chip text-brand' }} font-extrabold flex items-center justify-center text-[13px] num">{{ $c->code }}</span>
                <div class="flex-1 min-w-0">
                    <div class="font-bold text-[14px] truncate">{{ $c->name() }} @if ($c->symbol)<span class="text-muted">{{ $c->symbol }}</span>@endif</div>
                    <div class="text-[12px] text-muted">{{ $c->is_base ? __('Reporting currency') : ($c->is_active ? __('In use') : __('Hidden from forms')) }}</div>
                </div>
                @if ($c->is_base)
                    <span class="num font-bold text-muted px-3">1</span>
                @else
                    <form wire:submit="saveRate({{ $c->id }})" class="flex items-center gap-1.5">
                        <input wire:model="rates.{{ $c->id }}" class="input h-10 w-[120px] num text-center font-bold" dir="ltr" @cannot('rates.manage') disabled @endcannot>
                        @can('rates.manage')<button class="btn-ghost btn-sm h-10 w-10 px-0" title="{{ __('Save') }}">{!! icon('check', 'w-4 h-4') !!}</button>@endcan
                    </form>
                    @can('currencies.manage')
                        <button type="button" wire:click="toggle({{ $c->id }})" class="btn-ghost btn-sm h-10 hidden sm:inline-flex">{{ $c->is_active ? __('Hide') : __('Show') }}</button>
                    @endcan
                @endif
            </div>
            @error('rates.'.$c->id)<p class="error px-4 pb-2">{{ $message }}</p>@enderror
        @endforeach
    </div>

    @can('currencies.manage')
        @if ($adding)
            <form wire:submit="add" class="card p-4 space-y-3">
                <div class="font-extrabold">{{ __('Add currency') }}</div>
                <div class="grid grid-cols-3 gap-2">
                    <div><label class="field-label">{{ __('Code') }}</label><input wire:model="code" class="input num uppercase" dir="ltr" maxlength="3" placeholder="TRY">@error('code')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="field-label">{{ __('Symbol') }}</label><input wire:model="symbol" class="input" dir="ltr"></div>
                    <div><label class="field-label">{{ __('Per 1 USD') }}</label><input wire:model="rate" class="input num" dir="ltr">@error('rate')<p class="error">{{ $message }}</p>@enderror</div>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div><label class="field-label">پښتو</label><input wire:model="name_ps" class="input"></div>
                    <div><label class="field-label">دری</label><input wire:model="name_fa" class="input"></div>
                    <div><label class="field-label">English</label><input wire:model="name_en" class="input" dir="ltr">@error('name_en')<p class="error">{{ $message }}</p>@enderror</div>
                </div>
                <div class="flex gap-2"><button class="btn-brand">{{ __('Add') }}</button><button type="button" wire:click="$set('adding', false)" class="btn-ghost">{{ __('Cancel') }}</button></div>
            </form>
        @else
            <button type="button" wire:click="$set('adding', true)" class="btn-ghost">{!! icon('plus', 'w-4 h-4') !!} {{ __('Add currency') }}</button>
        @endif
    @endcan

    @if ($history->isNotEmpty())
        <div class="card overflow-hidden">
            <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('Recent rate changes') }}</div>
            @foreach ($history as $h)
                <div class="flex justify-between px-4 py-2 border-b border-divider last:border-b-0 text-[13px]">
                    <span class="num font-bold">{{ $h->currency?->code }}</span><span class="num">{{ money($h->rate, 4) }}</span><span class="num text-muted">{{ $h->effective_at->cal(true) }}</span>
                </div>
            @endforeach
        </div>
    @endif
</div>
