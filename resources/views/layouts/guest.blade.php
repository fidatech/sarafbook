@php $rtl = \App\Http\Middleware\SetLocale::isRtl(); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0E4A5C">
    <title>{{ $title ?? 'SarafBook' }}</title>
    @if (tenancy()->initialized)<link rel="manifest" href="{{ route('manifest') }}">@endif
    <link rel="icon" href="/img/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/img/icon-192.png">
    <link rel="preload" href="/fonts/vazirmatn-arabic.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-white">
<div class="min-h-dvh lg:grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)]">
    {{-- Brand side: a strip on phones, a full panel on computers --}}
    <aside class="relative overflow-hidden bg-brand text-white px-6 pt-8 pb-16 lg:p-12 flex flex-col">
        <svg class="absolute inset-0 w-full h-full opacity-[.09]" aria-hidden="true"><defs><pattern id="g" width="28" height="28" patternUnits="userSpaceOnUse"><path d="M0 14h28M14 0v28" stroke="#E8A33D" stroke-width="1"/></pattern></defs><rect width="100%" height="100%" fill="url(#g)"/></svg>
        <svg class="absolute -bottom-24 -end-24 w-80 h-80 opacity-[.14] hidden lg:block" viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="40" fill="none" stroke="#E8A33D" stroke-width="12"/></svg>
        <div class="relative flex items-center gap-3">
            @if ($logo = company_logo_url())
                <img src="{{ $logo }}" width="44" height="44" class="w-11 h-11 rounded-[13px] bg-white object-contain p-0.5" alt="">
            @else
                <img src="/img/icon.svg" width="44" height="44" class="rounded-[13px] ring-1 ring-white/20" alt="">
            @endif
            <div>
                <div class="font-extrabold text-[18px] leading-tight">{{ $brand ?? 'SarafBook' }}</div>
                <div class="text-[12.5px] text-white/70">{{ $tagline ?? __('SarafBook · sarafi accounting') }}</div>
            </div>
        </div>
        <div class="relative mt-auto hidden lg:block">
            <h2 class="font-extrabold text-[34px] leading-tight max-w-[460px]">{{ __('Every account, every currency, exact to the last afghani.') }}</h2>
            <ul class="mt-6 space-y-3 text-[15px] text-white/85">
                @foreach ([__('Credit, debit, exchange and hawala'), __('Statements with running balances'), __('Works on slow internet, on phone and computer')] as $li)
                    <li class="flex gap-2.5">{!! icon('check', 'w-5 h-5 text-accent shrink-0') !!} {{ $li }}</li>
                @endforeach
            </ul>
        </div>
        <div class="relative mt-10 hidden lg:flex gap-1 text-[13px]">
            @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                <a href="{{ url('/language/'.$code) }}" class="px-3 py-1.5 rounded-lg {{ app()->getLocale() === $code ? 'bg-white/15 font-bold' : 'text-white/70 hover:text-white' }}">{{ $label }}</a>
            @endforeach
        </div>
    </aside>

    <main class="relative -mt-10 lg:mt-0 px-4 pb-10 lg:p-12 flex flex-col items-center justify-center">
        <div class="w-full max-w-[420px]">
            {{ $slot }}
        </div>
        <div class="mt-6 flex justify-center gap-1 text-[13px] lg:hidden">
            @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                <a href="{{ url('/language/'.$code) }}" class="px-3 py-1.5 rounded-lg {{ app()->getLocale() === $code ? 'bg-chip font-bold' : 'text-muted' }}">{{ $label }}</a>
            @endforeach
        </div>
    </main>
</div>
@livewireScripts
</body>
</html>
