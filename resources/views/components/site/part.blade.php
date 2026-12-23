{{-- One explained part of the system: words beside each other on top, the real screen in full width under them. --}}
@props(['id' => null, 'eyebrow', 'title', 'text', 'points' => [], 'shot', 'caption' => null, 'tint' => false])
<section @if ($id) id="{{ $id }}" @endif class="scroll-mt-20 border-t border-line {{ $tint ? 'bg-[#E6EEF1]' : '' }}">
    <div class="site-wrap py-16 lg:py-24">
        <div class="grid lg:grid-cols-2 gap-x-14 gap-y-6">
            <div>
                <p class="site-eyebrow">{{ $eyebrow }}</p>
                <h2 class="site-h2">{{ $title }}</h2>
            </div>
            <div>
                <p class="site-lead">{{ $text }}</p>
                @if ($points)
                    <ul class="mt-5 space-y-2.5 text-[16px]">
                        @foreach ($points as $p)<li class="flex gap-3"><span class="mt-[11px] w-1.5 h-1.5 rounded-full bg-accent shrink-0"></span><span>{{ $p }}</span></li>@endforeach
                    </ul>
                @endif
            </div>
        </div>
        <x-site.shot :name="$shot" :alt="$eyebrow" :caption="$caption" class="mt-10" />
        {{ $slot }}
    </div>
</section>
