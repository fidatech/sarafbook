@php $rtl = \App\Http\Middleware\SetLocale::isRtl(); $wa = config('atlas.support_whatsapp'); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0E4A5C">
    <title>{{ $title ?? __('SarafBook · sarafi accounting') }}</title>
    <meta name="description" content="{{ __('Accounting for sarafis: credit and debit, exchange with profit, hawala, statements and reports. Dari, Pashto and English. Works on phone and computer, even on slow internet.') }}">
    <meta property="og:title" content="{{ __('SarafBook · sarafi accounting') }}">
    <meta property="og:description" content="{{ __('Credit and debit, exchange, hawala and statements for sarafis.') }}">
    <link rel="icon" href="/img/icon.svg" type="image/svg+xml">
    <link rel="preload" href="/fonts/vazirmatn-arabic.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-white flex flex-col" x-data="{ menu: false }">
<header class="sticky top-0 z-40 bg-white/90 backdrop-blur border-b border-line">
    <div class="max-w-[1180px] mx-auto px-4 lg:px-6 h-16 flex items-center gap-4">
        <a href="{{ url('/') }}" class="flex items-center gap-2.5 shrink-0">
            <img src="/img/icon.svg" width="36" height="36" class="rounded-[11px]" alt="">
            <span class="font-extrabold text-[17px]">{{ __('SarafBook') }}</span>
        </a>
        <nav class="hidden md:flex items-center gap-1 text-[14px] font-semibold text-muted ms-4">
            <a href="{{ url('/') }}#features" class="px-3 py-2 rounded-lg hover:text-ink hover:bg-chip">{{ __('Features') }}</a>
            <a href="{{ url('/') }}#migrate" class="px-3 py-2 rounded-lg hover:text-ink hover:bg-chip">{{ __('Old system') }}</a>
            <a href="{{ url('/') }}#pricing" class="px-3 py-2 rounded-lg hover:text-ink hover:bg-chip">{{ __('Pricing') }}</a>
            <a href="{{ url('/') }}#faq" class="px-3 py-2 rounded-lg hover:text-ink hover:bg-chip">{{ __('Questions') }}</a>
        </nav>
        <div class="ms-auto flex items-center gap-2">
            <div class="hidden sm:flex items-center text-[13px]">
                @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                    <a href="{{ url('/language/'.$code) }}" class="px-2 py-1 rounded-md {{ app()->getLocale() === $code ? 'font-bold text-ink' : 'text-muted' }}">{{ $label }}</a>
                @endforeach
            </div>
            <a href="{{ url('/login') }}" class="btn-ghost h-10 hidden sm:inline-flex">{{ __('Sign in') }}</a>
            <a href="{{ url('/register') }}" class="btn-brand h-10">{{ __('Start free') }}</a>
            <button type="button" class="icon-btn w-10 h-10 md:hidden" @click="menu = !menu" aria-label="{{ __('Menu') }}">{!! icon('more') !!}</button>
        </div>
    </div>
    <div x-cloak x-show="menu" x-transition class="md:hidden border-t border-line px-4 py-3 space-y-1 bg-white" @click="menu = false">
        <a href="{{ url('/') }}#features" class="block px-3 py-2.5 rounded-lg font-semibold hover:bg-chip">{{ __('Features') }}</a>
        <a href="{{ url('/') }}#migrate" class="block px-3 py-2.5 rounded-lg font-semibold hover:bg-chip">{{ __('Old system') }}</a>
        <a href="{{ url('/') }}#pricing" class="block px-3 py-2.5 rounded-lg font-semibold hover:bg-chip">{{ __('Pricing') }}</a>
        <a href="{{ url('/login') }}" class="block px-3 py-2.5 rounded-lg font-semibold hover:bg-chip">{{ __('Sign in') }}</a>
        <div class="flex gap-1 pt-2">
            @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                <a href="{{ url('/language/'.$code) }}" class="flex-1 text-center px-2 py-2 rounded-lg {{ app()->getLocale() === $code ? 'bg-chip font-bold' : 'text-muted' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>
</header>

<main class="flex-1">{{ $slot }}</main>

<footer class="bg-[#0B3A48] text-white/80">
    <div class="max-w-[1180px] mx-auto px-4 lg:px-6 py-10 grid gap-8 md:grid-cols-[1.4fr_1fr_1fr]">
        <div>
            <div class="flex items-center gap-2.5 mb-3">
                <img src="/img/icon.svg" width="34" height="34" class="rounded-[10px]" alt="">
                <span class="font-extrabold text-white text-[16px]">{{ __('SarafBook') }}</span>
            </div>
            <p class="text-[13.5px] max-w-[360px]">{{ __('Business systems for Afghanistan, starting with sarafi accounting. Made by Fida Technologies.') }}</p>
        </div>
        <div class="text-[14px] space-y-2">
            <div class="font-bold text-white">{{ __('Product') }}</div>
            <a href="{{ url('/') }}#features" class="block hover:text-white">{{ __('Features') }}</a>
            <a href="{{ url('/') }}#pricing" class="block hover:text-white">{{ __('Pricing') }}</a>
            <a href="{{ url('/register') }}" class="block hover:text-white">{{ __('Start free') }}</a>
            <a href="{{ url('/login') }}" class="block hover:text-white">{{ __('Sign in') }}</a>
        </div>
        <div class="text-[14px] space-y-2">
            <div class="font-bold text-white">{{ __('Contact') }}</div>
            <a href="https://wa.me/{{ $wa }}" class="flex items-center gap-2 hover:text-white">{!! icon('whatsapp', 'w-4 h-4') !!} <span class="num">+{{ $wa }}</span></a>
            <a href="mailto:info@fida.af" class="block hover:text-white num">info@fida.af</a>
            <a href="https://fida.af" class="block hover:text-white num">fida.af</a>
        </div>
    </div>
    <div class="border-t border-white/10 text-center text-[12.5px] py-4 text-white/60">© {{ date('Y') }} {{ __('Fida Technologies') }}</div>
</footer>
@livewireScripts
</body>
</html>
