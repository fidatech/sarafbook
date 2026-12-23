@props(['eyebrow', 'title', 'text' => null])
<section class="relative overflow-hidden">
    <div class="pointer-events-none absolute -end-24 -top-24 w-[220px] h-[220px] sm:w-[420px] sm:h-[420px] rounded-full bg-[#ffe9c2]" aria-hidden="true"></div>
    <div class="pointer-events-none absolute end-[30%] top-24 hidden lg:block w-28 h-28 rounded-full bg-[#d7f2e5]" aria-hidden="true"></div>
    <div class="site-wrap relative pt-8 lg:pt-12 pb-8 lg:pb-10">
        <p class="site-eyebrow">{{ $eyebrow }}</p>
        <h1 class="site-h1 max-w-[860px]">{{ $title }}</h1>
        @if ($text)<p class="site-lead mt-5 max-w-[640px]">{{ $text }}</p>@endif
        {{ $slot }}
    </div>
</section>
