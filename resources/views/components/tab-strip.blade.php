@props(['label' => null, 'icon' => null, 'bar' => true])
{{--
    A horizontal menu. It scrolls sideways when it does not fit: the chosen tab is brought into view, the edges fade
    where more is hidden, and on a computer two arrows step through it. With bar=false it sits inside a page (a card).
--}}
<nav {{ $attributes->merge(['class' => 'tabs '.($bar ? 'tabs-bar' : 'tabs-card').' print:hidden']) }} @if ($label) aria-label="{{ $label }}" @endif
     x-data="tabStrip" :class="{ 'tabs-more-start': start, 'tabs-more-end': end }">
    @if ($bar && $label)
        <span class="tabs-title">@if ($icon){!! fa($icon) !!}@endif<span>{{ $label }}</span></span>
    @endif
    <div class="tabs-view">
        <button type="button" class="tabs-arrow tabs-arrow-start" x-show="start" x-cloak @click="step(-1)" tabindex="-1" aria-hidden="true">{!! icon('back', 'w-4 h-4 ltr:rotate-0 rtl:rotate-180') !!}</button>
        <div class="tabs-scroll" x-ref="row" @scroll.passive="measure()">{{ $slot }}</div>
        <button type="button" class="tabs-arrow tabs-arrow-end" x-show="end" x-cloak @click="step(1)" tabindex="-1" aria-hidden="true">{!! icon('back', 'w-4 h-4 rotate-180 rtl:rotate-0') !!}</button>
    </div>
</nav>
