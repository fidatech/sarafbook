{{-- One explained part of the system: a white card with the words on one side and the real screen on the other. --}}
@props(['id' => null, 'eyebrow', 'title', 'text', 'points' => [], 'shot', 'caption' => null, 'flip' => false, 'tone' => '#e3eaff'])
<section @if ($id) id="{{ $id }}" @endif class="site-wrap scroll-mt-36 py-3">
    <div class="site-card p-5 sm:p-8 lg:p-10 grid lg:grid-cols-12 gap-x-10 gap-y-7 items-center">
        <div class="lg:col-span-5 {{ $flip ? 'lg:order-2' : '' }}">
            <p class="site-eyebrow" style="background: {{ $tone }}; color: #101a33">{{ $eyebrow }}</p>
            <h2 class="site-h2 !text-[clamp(22px,2.4vw,32px)]">{{ $title }}</h2>
            <p class="site-lead mt-4 !text-[16.5px]">{{ $text }}</p>
            @if ($points)
                <ul class="mt-5 space-y-2.5 text-[15.5px] font-semibold text-ink">
                    @foreach ($points as $p)<li class="flex gap-2.5"><span class="mt-0.5 text-brand shrink-0">{!! icon('check', 'w-5 h-5') !!}</span><span>{{ $p }}</span></li>@endforeach
                </ul>
            @endif
            {{ $slot }}
        </div>
        <x-site.shot :name="$shot" :alt="$eyebrow" :caption="$caption" class="lg:col-span-7" />
    </div>
</section>
