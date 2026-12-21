<div class="max-w-[760px] space-y-3">
    <x-slot:actions><button type="button" wire:click="edit" class="btn-brand h-10">{!! icon('plus') !!} {{ __('New plan') }}</button></x-slot:actions>
    @if ($editing !== null)
        <form wire:submit="save" class="card p-4 grid sm:grid-cols-5 gap-2 items-end">
            <div class="sm:col-span-2"><label class="field-label">{{ __('Name') }}</label><input wire:model="name" class="input">@error('name')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="field-label">{{ __('Price') }}</label><input wire:model="price" class="input num" dir="ltr">@error('price')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="field-label">{{ __('Period') }}</label><select wire:model="period" class="select"><option value="month">{{ __('per.month') }}</option><option value="year">{{ __('per.year') }}</option></select></div>
            <div><label class="field-label">{{ __('Max users') }}</label><input wire:model="max_users" class="input num" dir="ltr"></div>
            <div class="sm:col-span-5 flex gap-2"><button class="btn-brand">{{ __('Save') }}</button><button type="button" wire:click="$set('editing', null)" class="btn-ghost">{{ __('Cancel') }}</button></div>
        </form>
    @endif
    <div class="card overflow-hidden">
        @forelse ($plans as $p)
            <div class="flex items-center gap-3 px-4 py-3 border-b border-divider last:border-b-0 {{ $p->is_active ? '' : 'opacity-55' }}">
                <div class="flex-1"><div class="font-bold">{{ $p->name }}</div><div class="text-[12.5px] text-muted">{{ __(':n clients', ['n' => $p->subscriptions_count]) }}@if ($p->max_users) · {{ __('up to :n users', ['n' => $p->max_users]) }}@endif</div></div>
                <span class="num font-extrabold">{{ money($p->price) }} {{ $p->currency }} <span class="text-muted font-semibold text-[12px]">/ {{ __('per.'.$p->period) }}</span></span>
                <button type="button" wire:click="edit({{ $p->id }})" class="btn-ghost btn-sm">{!! icon('edit', 'w-4 h-4') !!}</button>
                <button type="button" wire:click="toggle({{ $p->id }})" class="btn-ghost btn-sm">{{ $p->is_active ? __('Hide') : __('Show') }}</button>
            </div>
        @empty
            <div class="px-4 py-10 text-center text-muted">{{ __('No plans yet.') }}</div>
        @endforelse
    </div>
</div>
