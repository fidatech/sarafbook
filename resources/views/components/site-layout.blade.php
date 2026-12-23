@php
    $rtl = \App\Http\Middleware\SetLocale::isRtl();
    $wa = config('atlas.support_whatsapp');
    $here = trim(request()->path(), '/');
    $nav = [['features', __('Features')], ['reporting', __('Reports')], ['pricing', __('Pricing')], ['moving', __('Old system')], ['security', __('Security')], ['help', __('Questions')], ['contact', __('Contact')]];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#2f5bea">
    <title>{{ isset($title) ? $title.' · '.__('SarafBook') : __('SarafBook · sarafi accounting') }}</title>
    <meta name="description" content="{{ $description ?? __('Accounting for sarafis: credit and debit, exchange with profit, hawala, statements and reports. Dari, Pashto and English. Works on phone and computer, even on slow internet.') }}">
    <meta property="og:title" content="{{ __('SarafBook · sarafi accounting') }}">
    <meta property="og:description" content="{{ __('Credit and debit, exchange, hawala and statements for sarafis.') }}">
    <meta property="og:image" content="{{ url('/img/site/en/dashboard.webp') }}">
    <link rel="icon" href="/img/icon.svg" type="image/svg+xml">
    <link rel="preload" href="/fonts/vazirmatn-arabic.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="site min-h-dvh bg-page flex flex-col" x-data="{ menu: false, zoom: null, zoomAlt: '' }" @keydown.escape.window="zoom = null">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:m-2 focus:px-4 focus:py-2 focus:rounded-lg focus:bg-white focus:shadow">{{ __('Skip to the content') }}</a>
<header class="sticky top-0 z-40 bg-page/90 backdrop-blur">
    <div class="site-wrap h-[68px] flex items-center gap-4">
        <a href="{{ url('/') }}" class="flex items-center gap-2.5 shrink-0">
            <img src="/img/icon.svg" width="34" height="34" class="rounded-[10px]" alt="">
            <span class="font-extrabold text-[19px] text-ink">{{ __('SarafBook') }}</span>
        </a>
        <nav class="hidden xl:flex items-center text-[14.5px] ms-4 whitespace-nowrap" aria-label="{{ __('Website') }}">
            @foreach ($nav as [$path, $label])
                <a href="{{ url('/'.$path) }}" @if ($here === $path) aria-current="page" @endif class="px-2.5 h-11 inline-flex items-center rounded-full {{ $here === $path ? 'bg-brand-soft text-[#1c3fb3] font-bold' : 'font-semibold text-muted hover:text-ink' }}">{{ $label }}</a>
            @endforeach
        </nav>
        <div class="ms-auto flex items-center gap-2 whitespace-nowrap">
            <div class="hidden sm:flex items-center text-[13px]">
                @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                    <a href="{{ url('/language/'.$code) }}" class="px-2 h-11 inline-flex items-center {{ app()->getLocale() === $code ? 'font-bold text-ink' : 'text-muted' }}">{{ $label }}</a>
                @endforeach
            </div>
            <a href="{{ url('/login') }}" class="hidden sm:inline-flex items-center h-11 px-4 rounded-full font-bold text-[14.5px] text-ink hover:bg-chip">{{ __('Sign in') }}</a>
            <a href="{{ url('/register') }}" class="site-btn site-btn-dark !h-11 !px-5 !text-[14.5px]">{{ __('Start free') }}</a>
            <button type="button" class="icon-btn w-11 h-11 xl:hidden" @click="menu = !menu" :aria-expanded="menu" aria-label="{{ __('Menu') }}">{!! icon('more') !!}</button>
        </div>
    </div>
    <div x-cloak x-show="menu" x-transition class="xl:hidden border-t border-line px-4 py-3 space-y-1 bg-page" @click="menu = false">
        @foreach ($nav as [$path, $label])
            <a href="{{ url('/'.$path) }}" class="block px-3 py-3 rounded-lg font-semibold hover:bg-chip {{ $here === $path ? 'text-brand' : '' }}">{{ $label }}</a>
        @endforeach
        <a href="{{ url('/login') }}" class="block px-3 py-3 rounded-lg font-semibold hover:bg-chip">{{ __('Sign in') }}</a>
        <div class="flex gap-1 pt-2">
            @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                <a href="{{ url('/language/'.$code) }}" class="flex-1 text-center px-2 py-3 rounded-lg {{ app()->getLocale() === $code ? 'bg-chip font-bold' : 'text-muted' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>
</header>

<main id="main" class="flex-1">{{ $slot }}</main>

{{-- A screenshot opened large, over the page. --}}
<div x-cloak x-show="zoom" x-transition.opacity role="dialog" aria-modal="true" aria-label="{{ __('Open the picture in full size') }}" class="fixed inset-0 z-50 bg-[#101a33]/85 p-3 sm:p-8 flex items-center justify-center" @click="zoom = null">
    <button type="button" class="absolute top-3 end-3 w-11 h-11 rounded-full bg-white text-ink inline-flex items-center justify-center" aria-label="{{ __('Close') }}" @click="zoom = null">{!! icon('x') !!}</button>
    <div class="max-w-full max-h-full overflow-auto rounded-[14px]" @click.stop><template x-if="zoom"><img :src="zoom" :alt="zoomAlt" class="block max-w-none w-[1100px] sm:w-auto sm:max-w-full sm:max-h-[88vh] h-auto bg-white"></template></div>
</div>

<footer class="bg-[#101a33] text-white/80">
    <div class="site-wrap py-14 grid gap-10 md:grid-cols-[1.4fr_1fr_1fr_1fr]">
        <div>
            <div class="flex items-center gap-2.5 mb-3">
                <img src="/img/icon.svg" width="34" height="34" class="rounded-[10px]" alt="">
                <span class="font-extrabold text-white text-[19px]">{{ __('SarafBook') }}</span>
            </div>
            <p class="text-[14px] leading-[1.9] max-w-[340px]">{{ __('Business systems for Afghanistan, starting with sarafi accounting. Made by Fida Technologies.') }}</p>
        </div>
        <div class="text-[14.5px] space-y-2.5">
            <div class="font-bold text-white">{{ __('Product') }}</div>
            @foreach (array_slice($nav, 0, 3) as [$path, $label])<a href="{{ url('/'.$path) }}" class="block hover:text-white">{{ $label }}</a>@endforeach
            <a href="{{ url('/register') }}" class="block hover:text-white">{{ __('Start free') }}</a>
            <a href="{{ url('/login') }}" class="block hover:text-white">{{ __('Sign in') }}</a>
        </div>
        <div class="text-[14.5px] space-y-2.5">
            <div class="font-bold text-white">{{ __('Good to know') }}</div>
            @foreach (array_slice($nav, 3, 3) as [$path, $label])<a href="{{ url('/'.$path) }}" class="block hover:text-white">{{ $label }}</a>@endforeach
        </div>
        <div class="text-[14.5px] space-y-2.5">
            <div class="font-bold text-white">{{ __('Contact') }}</div>
            <a href="https://wa.me/{{ $wa }}" class="flex items-center gap-2 hover:text-white">{!! icon('whatsapp', 'w-4 h-4') !!} <span class="num">+{{ $wa }}</span></a>
            <a href="mailto:info@fida.af" class="block hover:text-white num">info@fida.af</a>
            <a href="https://fida.af" class="block hover:text-white num">fida.af</a>
        </div>
    </div>
    <div class="border-t border-white/15 text-center text-[13px] py-5 text-white/75">© {{ date('Y') }} {{ __('Fida Technologies') }}</div>
</footer>
@livewireScripts
</body>
</html>
