@props(['label', 'value', 'icon' => 'chart', 'tone' => 'brand', 'foot' => null, 'href' => null])
<{{ $href ? 'a' : 'div' }} @if ($href) href="{{ $href }}" wire:navigate @endif class="card p-4 lg:p-5 flex flex-col gap-3 {{ $href ? 'hover:border-brand/30 transition' : '' }}">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <div class="text-[12.5px] font-semibold text-muted">{{ $label }}</div>
            <div class="num font-extrabold text-[22px] lg:text-[25px] leading-tight mt-1">{{ $value }}</div>
        </div>
        <x-tone-icon :icon="$icon" :tone="$tone" size="w-11 h-11" />
    </div>
    @if ($foot)<div class="text-[12.5px] text-muted">{!! $foot !!}</div>@endif
</{{ $href ? 'a' : 'div' }}>
