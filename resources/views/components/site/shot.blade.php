@props(['name', 'alt' => '', 'caption' => null, 'eager' => false, 'phone' => false])
@php $loc = in_array(app()->getLocale(), ['fa', 'ps', 'en'], true) ? app()->getLocale() : 'fa'; $src = "/img/site/{$loc}/{$name}.webp"; @endphp
<figure {{ $attributes }}>
    @if ($phone)
        <img src="{{ $src }}" alt="{{ $alt }}" width="780" height="1600" loading="lazy" decoding="async" class="block w-full max-w-[300px] mx-auto h-auto rounded-[28px] border-[6px] border-ink bg-white">
    @else
        <a href="{{ $src }}" target="_blank" rel="noopener" class="block" aria-label="{{ __('Open the picture in full size') }}: {{ $alt }}">
            <img src="{{ $src }}" alt="{{ $alt }}" width="1360" height="850" @if ($eager) fetchpriority="high" @else loading="lazy" decoding="async" @endif class="site-shot">
        </a>
    @endif
    @if ($caption)<figcaption class="mt-3 text-[13.5px] text-muted text-center">{{ $caption }}</figcaption>@endif
</figure>
