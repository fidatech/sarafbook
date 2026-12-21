@props(['label' => null, 'selected' => null, 'types' => '', 'placeholder' => null])
@php $listId = 'acc-list-'.\Illuminate\Support\Str::random(6); @endphp
{{-- Usage: <x-account-picker wire:model.live="accountId" :selected="$account" />, or x-model="row.account" inside an Alpine form --}}
<div x-data="accountPicker({ url: '{{ route('lookup.accounts') }}', types: '{{ $types }}', label: @js($selected ? $selected->name.' · #'.$selected->number : '') })"
     x-modelable="value" {{ $attributes->filter(fn ($v, $k) => str_starts_with($k, 'wire:model') || str_starts_with($k, 'x-model')) }} @if ($selected) x-init="value = {{ $selected->id }}" @endif
     class="relative" @click.outside="open = false">
    @if ($label)<label class="field-label">{{ $label }}</label>@endif
    <div x-show="value" class="flex items-center gap-2 h-[40px] max-lg:h-[46px] px-3.5 rounded-[9px] max-lg:rounded-[13px] border border-[#D5DEE3] bg-[#F8FAFB]">
        {!! icon('users', 'w-[18px] h-[18px] text-muted') !!}
        <span class="flex-1 font-bold text-[13.5px] truncate" x-text="label"></span>
        <button type="button" @click="clear()" class="w-8 h-8 -me-1.5 rounded-lg text-muted hover:bg-chip flex items-center justify-center" aria-label="{{ __('Change account') }}">{!! icon('x', 'w-4 h-4') !!}</button>
    </div>
    <div x-show="!value" class="relative">
        <input x-ref="q" type="search" x-model="q" @input="search()" @focus="search()" @keydown="key($event)" autocomplete="off"
               role="combobox" aria-autocomplete="list" aria-controls="{{ $listId }}" :aria-expanded="open && !value ? 'true' : 'false'" aria-label="{{ $label ?? __('Account') }}"
               class="input ps-10" placeholder="{{ $placeholder ?? __('Name, number or phone') }}">
        <span class="absolute inset-y-0 start-3 flex items-center text-muted pointer-events-none">{!! icon('search', 'w-[18px] h-[18px]') !!}</span>
        <span x-show="loading" class="absolute inset-y-0 end-3 flex items-center text-muted text-xs">…</span>
    </div>
    <div x-cloak x-show="open && !value" class="absolute z-40 mt-1.5 w-full card shadow-[0_12px_28px_rgba(20,36,43,.14)] max-h-[300px] overflow-y-auto" id="{{ $listId }}" role="listbox" aria-label="{{ $label ?? __('Account') }}">
        <template x-for="(it, i) in items" :key="it.id">
            <button type="button" role="option" :aria-selected="i === active ? 'true' : 'false'" @click="pick(i)" @mouseenter="active = i" :class="i === active ? 'bg-brand-soft' : ''"
                    class="w-full flex items-center gap-3 px-3.5 py-2.5 text-start border-b border-divider last:border-b-0">
                <span class="min-w-9 h-9 px-2 rounded-full bg-chip text-brand font-extrabold flex items-center justify-center text-[12.5px] num shrink-0" x-text="it.n"></span>
                <span class="flex-1 min-w-0">
                    <span class="block font-bold text-[14px] truncate" x-text="it.name"></span>
                    <span class="block text-[12px] text-muted truncate"><span x-text="it.type"></span><span x-show="it.phone"> · <bdi class="num" dir="ltr" x-text="it.phone"></bdi></span></span>
                </span>
            </button>
        </template>
        <div x-show="!items.length" role="status" class="px-4 py-5 text-center text-muted text-[13px]">{{ __('No account found.') }}</div>
    </div>
</div>
