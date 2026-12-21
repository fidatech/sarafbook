@props(['model', 'id' => 'whatsapp', 'default' => 'af'])
{{-- WhatsApp number with a country picker (flag + code). Keeps the Livewire property as "+93700111222". Always left-to-right. --}}
<div x-data="phoneInput(@js(\App\Support\Countries::forJs()), @js($default), $wire.entangle('{{ $model }}'))" class="relative" dir="ltr" @keydown.escape="open = false" @click.outside="open = false">
    <div class="flex items-stretch h-[40px] max-lg:h-[46px] rounded-[9px] max-lg:rounded-[13px] border border-[#D5DEE3] bg-white focus-within:border-brand/60 focus-within:ring-[3px] focus-within:ring-brand/15">
        <button type="button" @click="open = !open; $nextTick(() => open && $refs.find.focus())" class="flex items-center gap-1.5 ps-3 pe-2 border-e border-[#D5DEE3] rounded-s-[9px] bg-[#F3F6F7] hover:bg-line shrink-0"
                :aria-expanded="open" aria-haspopup="listbox" aria-label="{{ __('Country code') }}">
            <img :src="'/img/flags/' + country.iso + '.webp'" width="24" height="18" alt="" class="rounded-[3px] ring-1 ring-black/10">
            <span class="num font-bold text-[13px]" x-text="'+' + country.dial"></span>
            <svg class="w-3.5 h-3.5 text-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.5 7.5 10 12l4.5-4.5"/></svg>
        </button>
        <span class="flex items-center ps-2.5 text-credit">{!! icon('whatsapp', 'w-[18px] h-[18px]') !!}</span>
        <input id="{{ $id }}" type="tel" inputmode="tel" autocomplete="tel-national" x-model="local" @input="sync()" @paste="$nextTick(() => parse(local))"
               class="flex-1 min-w-0 px-2.5 bg-transparent text-[13.5px] max-lg:text-[16px] outline-none num" placeholder="700 123 456" {{ $attributes }}>
    </div>
    <div x-cloak x-show="open" x-transition.opacity class="absolute z-40 mt-1.5 w-full sm:w-[300px] start-0 card shadow-[0_14px_38px_rgba(18,28,45,.16)] overflow-hidden" role="listbox">
        <div class="p-2 border-b border-divider"><input x-ref="find" x-model="q" type="search" class="input h-9 text-[13.5px]" placeholder="{{ __('Search country or code') }}" aria-label="{{ __('Search country or code') }}"
            @keydown.enter.prevent="filtered.length && pick(filtered[0])"></div>
        <ul class="max-h-[240px] overflow-y-auto py-1">
            <template x-for="c in filtered" :key="c.iso">
                <li><button type="button" @click="pick(c)" class="w-full flex items-center gap-2.5 px-3 py-2 text-[13.5px] hover:bg-chip" :class="c.iso === country.iso && 'bg-brand-soft font-bold'" role="option" :aria-selected="c.iso === country.iso">
                    <img :src="'/img/flags/' + c.iso + '.webp'" width="24" height="18" alt="" loading="lazy" class="rounded-[3px] ring-1 ring-black/10">
                    <span class="flex-1 text-start truncate" x-text="c.name"></span><span class="num text-muted" x-text="'+' + c.dial"></span>
                </button></li>
            </template>
        </ul>
    </div>
</div>
