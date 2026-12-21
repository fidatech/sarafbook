@php $rtl = \App\Http\Middleware\SetLocale::isRtl(); $s = auth('seller')->user(); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="theme-color" content="#0E4A5C">
    <title>{{ $title ?? '' }} · {{ __('Reseller panel') }}</title>
    <link rel="icon" href="/img/icon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh">
<header class="sticky top-0 z-30 h-[60px] bg-white border-b border-line">
    <div class="max-w-[1200px] mx-auto h-full flex items-center gap-3 px-3 lg:px-6">
        <img src="/img/icon.svg" class="w-9 h-9 rounded-[10px]" alt="">
        <div class="flex-1 min-w-0"><div class="font-extrabold text-[14.5px] leading-tight">{{ __('SarafBook') }}</div><div class="text-[11px] text-muted">{{ __('Reseller panel') }}</div></div>
        <div class="hidden sm:flex seg">@foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)<a href="{{ url('/language/'.$code) }}" class="seg-item h-8 px-2.5 text-[12px]" aria-current="{{ app()->getLocale() === $code ? 'true' : 'false' }}">{{ $label }}</a>@endforeach</div>
        <span class="hidden sm:block font-bold text-[13.5px]">{{ $s?->name }}</span>
        <form method="POST" action="{{ route('reseller.logout') }}">@csrf<button class="icon-btn w-10 h-10" title="{{ __('Sign out') }}">{!! icon('logout', 'w-5 h-5') !!}</button></form>
    </div>
</header>
<main class="max-w-[1200px] mx-auto px-3 lg:px-6 py-5">{{ $slot }}</main>
<div x-data="{ msg: '' }" x-on:toast.window="msg = $event.detail.message; setTimeout(() => msg = '', 3500)" class="fixed z-[60] inset-x-0 bottom-6 flex justify-center pointer-events-none px-4">
    <div x-cloak x-show="msg" x-transition class="px-4 py-3 rounded-[12px] bg-ink text-white text-[14px] font-semibold shadow-lg" x-text="msg"></div>
</div>
</body>
</html>
