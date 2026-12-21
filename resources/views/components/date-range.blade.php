@props(['from' => 'from', 'to' => 'to', 'live' => true, 'placeholder' => null])
{{--
    A date range in one control: <x-date-range from="from" to="to" />. A button shows the range; it opens a calendar
    (two months, in the user's calendar) with the usual periods beside it. The Livewire values stay "YYYY-MM-DD".
--}}
@php
    $cal = \App\Support\Cal::current();
    $days = match (app()->getLocale()) { 'fa' => ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'], 'ps' => ['ش', 'ی', 'د', 'د', 'چ', 'پ', 'ج'], default => ['Sa', 'Su', 'Mo', 'Tu', 'We', 'Th', 'Fr'] };
    $presets = ['today' => __('Today'), 'yesterday' => __('Yesterday'), 'week' => __('7 days'), 'month30' => __('30 days'), 'thisMonth' => __('This month'), 'lastMonth' => __('Last month'), 'thisYear' => __('This year'), 'all' => __('All dates')];
@endphp
<div x-data="dateRange('{{ $cal }}', $wire.entangle('{{ $from }}'){{ $live ? '.live' : '' }}, $wire.entangle('{{ $to }}'){{ $live ? '.live' : '' }}, { months: @js(\App\Support\Cal::months()), days: @js($days) })"
     {{ $attributes->merge(['class' => 'relative']) }} @click.outside="open = false" @keydown.escape.window="open = false">
    <button type="button" @click="open = !open" class="dr-button" :class="open && 'dr-open'" aria-haspopup="dialog" :aria-expanded="open">
        <span class="text-muted shrink-0">{!! icon('clock', 'w-[17px] h-[17px]') !!}</span>
        <span class="flex-1 min-w-0 text-start num truncate" dir="ltr" x-show="label" x-text="label"></span>
        <span class="flex-1 min-w-0 text-start text-muted truncate" x-show="!label">{{ $placeholder ?? __('All dates') }}</span>
        <span x-show="label" @click.stop="clear()" class="w-6 h-6 -me-1 rounded-md flex items-center justify-center text-muted hover:bg-debit-soft hover:text-debit" role="button" aria-label="{{ __('Clear') }}">{!! icon('x', 'w-3.5 h-3.5') !!}</span>
    </button>

    <div x-cloak x-show="open" x-transition.opacity class="dr-panel" role="dialog" aria-label="{{ __('Dates') }}">
        <div class="dr-presets">
            @foreach ($presets as $key => $label)
                <button type="button" @click="preset('{{ $key }}')" class="dr-preset">{{ $label }}</button>
            @endforeach
        </div>
        <div class="flex-1 min-w-0 p-3">
            <div class="flex items-center justify-between mb-2">
                <button type="button" @click="step(-1)" class="dr-nav" aria-label="{{ __('Earlier') }}">{!! icon('back', 'w-4 h-4 ltr:rotate-0 rtl:rotate-180') !!}</button>
                <span class="text-[12px] text-muted" x-text="a ? (b ? show(a) + ' → ' + show(b) : show(a) + ' → …') : @js(__('Choose the first day'))" dir="ltr"></span>
                <button type="button" @click="step(1)" class="dr-nav" aria-label="{{ __('Later') }}">{!! icon('back', 'w-4 h-4 rotate-180 rtl:rotate-0') !!}</button>
            </div>
            <div class="flex gap-4">
                <template x-for="pane in panes()" :key="pane[0] + '-' + pane[1]">
                    <div class="flex-1 min-w-0">
                        <div class="text-center font-extrabold text-[13.5px] mb-1.5"><span x-text="months[pane[1] - 1]"></span> <span class="num" x-text="pane[0]"></span></div>
                        <div class="grid grid-cols-7 text-center text-[11px] font-bold text-muted mb-1">
                            <template x-for="(w, i) in days" :key="i"><span x-text="w"></span></template>
                        </div>
                        <div class="grid grid-cols-7 gap-y-0.5" @mouseleave="hover = ''">
                            <template x-for="(c, i) in cells(pane[0], pane[1])" :key="i">
                                <button type="button" class="dr-day num" :style="c ? '' : 'visibility:hidden'" :disabled="!c" @click="c && pick(c.iso)" @mouseenter="hover = c ? c.iso : ''"
                                        :class="c && { 'dr-edge': state(c.iso) === 'edge', 'dr-in': state(c.iso) === 'in', 'dr-today': isToday(c.iso) }" x-text="c ? c.d : ''"></button>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
            <div class="flex items-center justify-between gap-2 mt-3 pt-2.5 border-t border-divider">
                <button type="button" @click="clear()" class="text-[12.5px] font-bold text-muted hover:text-debit">{{ __('All dates') }}</button>
                <div class="flex gap-2">
                    <button type="button" @click="open = false" class="btn-light btn-sm">{{ __('Cancel') }}</button>
                    <button type="button" @click="apply()" :disabled="!a" class="btn-brand btn-sm">{{ __('Apply') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>
