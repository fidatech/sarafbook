@props(['name', 'alt' => '', 'caption' => null, 'eager' => false, 'phone' => false])
@php $loc = in_array(app()->getLocale(), ['fa', 'ps', 'en'], true) ? app()->getLocale() : 'fa'; $src = "/img/site/{$loc}/{$name}.webp"; @endphp
<figure {{ $attributes }}>
    @if ($phone)
        <img src="{{ $src }}" alt="{{ $alt }}" width="780" height="1600" loading="lazy" decoding="async" class="block w-full max-w-[290px] mx-auto h-auto rounded-[30px] border-[7px] border-[#101a33] bg-white shadow-[0_24px_50px_rgb(16_26_51/0.25)]">
    @else
        <button type="button" class="site-frame" @click="zoom = @js($src); zoomAlt = @js($alt)" aria-label="{{ __('Open the picture in full size') }}: {{ $alt }}">
            <span class="site-frame-bar" aria-hidden="true"><i></i><i></i><i></i></span>
            <img src="{{ $src }}" alt="{{ $alt }}" width="1360" height="850" @if ($eager) fetchpriority="high" @else loading="lazy" decoding="async" @endif>
        </button>
    @endif
    @if ($caption)<figcaption class="mt-3 text-[13.5px] font-medium text-muted text-center">{{ $caption }}</figcaption>@endif
</figure>
