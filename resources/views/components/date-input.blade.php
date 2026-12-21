@props(['model', 'live' => false, 'time' => false, 'id' => null, 'clear' => true])
{{--
    One box for a date, or a date and time, in the user's calendar: <x-date-input model="date" time />.
    Pressing it opens a small calendar (and the time under it). The Livewire value is always Gregorian:
    "2026-12-16" or "2026-12-16T14:30".
--}}
@php
    $cal = \App\Support\Cal::current();
    $days = match (app()->getLocale()) { 'fa' => ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'], 'ps' => ['ش', 'ی', 'د', 'د', 'چ', 'پ', 'ج'], default => ['Sa', 'Su', 'Mo', 'Tu', 'We', 'Th', 'Fr'] };
@endphp
<div x-data="datePick('{{ $cal }}', $wire.entangle('{{ $model }}'){{ $live ? '.live' : '' }}, {{ $time ? 'true' : 'false' }}, { months: @js(\App\Support\Cal::months()) })"
     {{ $attributes->merge(['class' => 'dp relative block min-w-0']) }} @click.outside="open = false" @keydown.escape="if (open) { $event.stopPropagation(); open = false; $refs.box.focus(); }">
    <button type="button" x-ref="box" @if ($id) id="{{ $id }}" @endif @click="toggle()" class="dr-button dp-button" :class="open && 'dr-open'" aria-haspopup="dialog" :aria-expanded="open ? 'true' : 'false'"
            :aria-label="@js($time ? __('Date and time') : __('Date')) + (value ? ': ' + label : '')">
        <span class="text-muted shrink-0">{!! icon('clock', 'w-[17px] h-[17px]') !!}</span>
        <span class="flex-1 min-w-0 text-start num truncate" dir="ltr" x-show="value" x-text="label"></span>
        <span class="flex-1 min-w-0 text-start text-muted truncate" x-show="!value">{{ $time ? __('Date and time') : __('Date') }}</span>
        @if ($clear && ! $time)
            <span x-show="value" x-cloak @click.stop="clear()" class="w-6 h-6 -me-1 rounded-md flex items-center justify-center text-muted hover:bg-debit-soft hover:text-debit" role="button" aria-label="{{ __('Clear') }}">{!! icon('x', 'w-3.5 h-3.5') !!}</span>
        @endif
    </button>

    <div x-cloak x-show="open" x-ref="panel" :style="place" class="dp-panel" role="dialog" aria-label="{{ $time ? __('Date and time') : __('Date') }}">
        <div class="flex items-center justify-between mb-2">
            <button type="button" @click="step(-1)" class="dr-nav" aria-label="{{ __('Earlier') }}">{!! icon('back', 'w-4 h-4 ltr:rotate-0 rtl:rotate-180') !!}</button>
            <span class="font-extrabold text-[13.5px]"><span x-text="months[vm - 1]"></span> <span class="num" x-text="vy"></span></span>
            <button type="button" @click="step(1)" class="dr-nav" aria-label="{{ __('Later') }}">{!! icon('back', 'w-4 h-4 rotate-180 rtl:rotate-0') !!}</button>
        </div>
        <div class="grid grid-cols-7 text-center text-[11px] font-bold text-muted mb-1">@foreach ($days as $w)<span>{{ $w }}</span>@endforeach</div>
        <div class="grid grid-cols-7 gap-y-0.5">
            <template x-for="(c, i) in cells()" :key="vy + '-' + vm + '-' + i">
                <button type="button" class="dr-day num" :style="c ? '' : 'visibility:hidden'" :disabled="!c" @click="c && pick(c.iso)"
                        :class="c && { 'dr-edge': c.iso === day, 'dr-today': c.iso === today() }" :aria-pressed="c && c.iso === day ? 'true' : 'false'" x-text="c ? c.d : ''"></button>
            </template>
        </div>
        @if ($time)
            <div class="flex items-center gap-2 mt-3 pt-2.5 border-t border-divider" dir="ltr">
                <span class="text-muted">{!! icon('clock', 'w-4 h-4') !!}</span>
                <select data-native x-model="hh" @change="write()" class="dp-time num" aria-label="{{ __('Hour') }}">@for ($h = 0; $h < 24; $h++)<option value="{{ sprintf('%02d', $h) }}">{{ sprintf('%02d', $h) }}</option>@endfor</select>
                <span class="font-extrabold">:</span>
                <select data-native x-model="mm" @change="write()" class="dp-time num" aria-label="{{ __('Minute') }}">@for ($n = 0; $n < 60; $n++)<option value="{{ sprintf('%02d', $n) }}">{{ sprintf('%02d', $n) }}</option>@endfor</select>
                <button type="button" @click="now()" class="btn-ghost btn-sm ms-auto">{{ __('Now') }}</button>
            </div>
        @endif
        <div class="flex items-center justify-between gap-2 mt-3 pt-2.5 border-t border-divider">
            <button type="button" @click="pick(today()); @if (! $time) open = false; @endif" class="text-[12.5px] font-bold text-brand hover:underline">{{ __('Today') }}</button>
            <button type="button" @click="open = false; $refs.box.focus()" class="btn-brand btn-sm">{{ __('Done') }}</button>
        </div>
    </div>
</div>
