@props(['eyebrow', 'title', 'text' => null])
<section class="site-wrap pt-14 lg:pt-20 pb-12 lg:pb-16">
    <p class="site-eyebrow">{{ $eyebrow }}</p>
    <h1 class="site-h1 max-w-[900px]">{{ $title }}</h1>
    @if ($text)<p class="site-lead mt-6 max-w-[640px]">{{ $text }}</p>@endif
    {{ $slot }}
</section>
