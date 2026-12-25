@php
    use App\Http\Middleware\SetLocale;
    use App\Support\Central\Menu;
    $rtl = SetLocale::isRtl();
    $user = auth()->user();
    $pageTitle = $title ?? '';
    $menu = $user ? Menu::sections() : [];
    $roleNames = \App\Support\Central\Staff::ROLES;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}" data-msg-error="{{ __('That did not work. Please try again.') }}" data-msg-offline="{{ __('No internet. Check your connection and try again.') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0E4A5C">
    <title>{{ $pageTitle }} · {{ __('SarafBook') }} {{ __('Control panel') }}</title>
    <link rel="icon" href="/img/icon.svg" type="image/svg+xml">
    <link rel="preload" href="/fonts/vazirmatn-arabic.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh" x-data="{ drawer: false }" x-on:keydown.window.escape="drawer = false">
<a href="#main" class="skip-link">{{ __('Skip to the content') }}</a>

<aside class="fixed inset-y-0 start-0 z-50 w-[264px] bg-white border-e border-side-line flex flex-col transition-transform print:hidden
              max-lg:translate-x-[calc(100%*var(--dir))] lg:translate-x-0"
       :class="drawer && 'max-lg:translate-x-0! shadow-[0_14px_38px_rgba(18,28,45,.18)]'" style="--dir: {{ $rtl ? 1 : -1 }}">
    <a href="{{ route('admin.home') }}" wire:navigate class="h-[60px] shrink-0 flex items-center gap-2.5 px-4 border-b border-side-line">
        <img src="/img/icon.svg" class="w-9 h-9 rounded-[10px]" alt="">
        <span class="min-w-0">
            <span class="block font-extrabold text-[14.5px] leading-tight">{{ __('SarafBook') }}</span>
            <span class="block text-[11px] text-[#5E6F74]">{{ __('Control panel') }}</span>
        </span>
    </a>
    <nav class="flex-1 overflow-y-auto px-2.5 py-2" aria-label="{{ __('Menu') }}">
        <ul class="sidebar-menu px-0.5!">
        @foreach ($menu as $heading => $items)
            <li class="menu-heading"><span>{{ $heading }}</span></li>
            @foreach ($items as [$label, $menuIcon, $route, $match, $ability, $count])
                @php $on = request()->routeIs(...explode('|', $match)); @endphp
                <li class="menu-item {{ $on ? 'active' : '' }}">
                    <a href="{{ route($route) }}" wire:navigate class="menu-link" @if ($on) aria-current="page" @endif>
                        <span class="menu-icon">{!! icon($menuIcon, 'w-[17px] h-[17px]') !!}</span><span class="menu-text">{{ $label }}</span>
                        @if ($count)<span class="menu-badge num bg-debit! text-white!">{{ $count }}</span>@endif
                    </a>
                </li>
            @endforeach
        @endforeach
        </ul>
    </nav>
</aside>
<div x-cloak x-show="drawer" x-transition.opacity class="fixed inset-0 z-40 bg-ink/40 lg:hidden" @click="drawer = false"></div>

<div class="lg:ps-[264px] min-h-dvh flex flex-col">
    <header class="sticky top-0 z-30 h-[60px] bg-white/92 backdrop-blur border-b border-line print:hidden">
        <div class="h-full flex items-center gap-2.5 px-3 lg:px-6">
            <button type="button" class="icon-btn w-10 h-10 lg:hidden" @click="drawer = true" aria-label="{{ __('Menu') }}">{!! icon('more', 'w-5 h-5 rotate-90') !!}</button>
            @isset($back)
                <a href="{{ $back }}" wire:navigate class="icon-btn w-10 h-10 lg:hidden" aria-label="{{ __('Back') }}">{!! icon('back', 'w-5 h-5 '.($rtl ? '' : 'rotate-180')) !!}</a>
            @endisset
            <div class="flex-1 min-w-0 lg:hidden font-extrabold text-[16px] truncate">{{ $pageTitle }}</div>
            @if (\App\Support\Central\Staff::allows($user, 'clients.view'))
                <form action="{{ route('admin.tenants') }}" method="GET" class="hidden lg:flex items-center gap-2 w-[300px] h-10 px-3 rounded-[10px] border border-line bg-white text-muted focus-within:border-brand/50">
                    {!! icon('search', 'w-[17px] h-[17px]') !!}
                    <input name="q" class="flex-1 min-w-0 bg-transparent outline-none text-[13.5px] text-ink placeholder:text-muted" placeholder="{{ __('Search clients') }}">
                </form>
            @endif
            <div class="flex items-center gap-1.5 lg:ms-auto">
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" @click="open = !open" class="h-10 px-2.5 rounded-[10px] bg-page hover:bg-brand-soft hover:text-brand flex items-center gap-1.5 text-[12.5px] font-bold">
                        {!! icon('globe', 'w-[17px] h-[17px]') !!}<span class="uppercase">{{ app()->getLocale() === 'fa' ? 'DA' : strtoupper(app()->getLocale()) }}</span>
                    </button>
                    <div x-cloak x-show="open" x-transition class="absolute end-0 mt-2 w-40 card p-1.5 shadow-[0_14px_38px_rgba(18,28,45,.14)] z-50">
                        @foreach (SetLocale::LOCALES as $code => $label)
                            <a href="{{ url('/language/'.$code) }}" class="block px-3 py-2 rounded-lg text-[13.5px] {{ app()->getLocale() === $code ? 'bg-brand-soft text-brand font-bold' : 'hover:bg-page' }}">{{ $label }}</a>
                        @endforeach
                    </div>
                </div>
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" @click="open = !open" class="w-10 h-10 rounded-full bg-brand-soft text-brand font-extrabold flex items-center justify-center">{{ mb_substr($user->name, 0, 1) }}</button>
                    <div x-cloak x-show="open" x-transition class="absolute end-0 mt-2 w-60 card p-1.5 shadow-[0_14px_38px_rgba(18,28,45,.14)] z-50">
                        <div class="px-2.5 py-2">
                            <span class="block font-bold text-[13.5px] truncate">{{ $user->name }}</span>
                            <span class="block text-[12px] text-muted truncate">{{ __($roleNames[$user->staff_role] ?? 'Owner') }} · <span dir="ltr">{{ $user->email }}</span></span>
                        </div>
                        <div class="h-px bg-divider my-1"></div>
                        <form method="POST" action="{{ route('admin.logout') }}">@csrf
                            <button class="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-[13.5px] text-debit hover:bg-debit-soft">{!! icon('logout', 'w-4 h-4') !!} {{ __('Sign out') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main id="main" tabindex="-1" class="flex-1 px-3 lg:px-6 pt-4 lg:pt-5 pb-12 w-full max-w-[1400px] mx-auto outline-none">
        <div class="flex items-center justify-between gap-4 flex-wrap card px-4 lg:px-5 py-3 lg:py-3.5 mb-4 lg:mb-5 print:hidden">
            <div class="flex items-center gap-3.5 min-w-0">
                <span class="hidden sm:flex w-11 h-11 rounded-[12px] bg-brand-soft text-brand items-center justify-center shrink-0">{!! icon($icon ?? 'home', 'w-5 h-5') !!}</span>
                <div class="min-w-0">
                    <h1 class="font-extrabold text-[17px] lg:text-[19px] leading-tight truncate">{{ $pageTitle }}</h1>
                    <nav class="flex items-center gap-1.5 text-[12.5px] text-muted mt-0.5 flex-wrap">
                        <a href="{{ route('admin.home') }}" wire:navigate class="text-brand hover:underline">{{ __('Control panel') }}</a>
                        @isset($back)<span class="opacity-50">/</span><a href="{{ $back }}" wire:navigate class="text-brand hover:underline">{{ $backLabel ?? __('Back') }}</a>@endisset
                        <span class="opacity-50">/</span><span class="truncate">{{ $pageTitle }}</span>
                    </nav>
                </div>
            </div>
            @isset($actions)<div data-page-actions class="flex items-center gap-2 flex-wrap">{{ $actions }}</div>@endisset
        </div>
        @if (session('ok'))<div class="mb-4 px-4 py-3 rounded-[12px] bg-credit-soft text-credit-ink font-semibold text-[14px]">{{ session('ok') }}</div>@endif
        @if (session('status'))<div role="status" class="mb-4 px-4 py-3 rounded-[12px] bg-credit-soft text-credit-ink font-semibold text-[14px]">{{ session('status') }}</div>@endif
        @if (session('error'))<div class="mb-4 px-4 py-3 rounded-[12px] bg-debit-soft text-debit-ink font-semibold text-[14px]">{{ session('error') }}</div>@endif
        {{ $slot }}
    </main>
    <footer class="hidden lg:flex justify-between px-6 py-3.5 border-t border-line bg-white text-[12.5px] text-muted print:hidden">
        <span>© {{ date('Y') }} {{ __('Fida Technologies') }}</span><span>{{ __('SarafBook') }} · {{ __('Control panel') }}</span>
    </footer>
</div>
<div x-data="{ msg: '' }" x-on:toast.window="msg = $event.detail.message; clearTimeout(window.__t); window.__t = setTimeout(() => msg = '', 3500)" class="fixed z-[60] inset-x-0 bottom-6 flex justify-center pointer-events-none px-4" role="status" aria-live="polite">
    <div x-cloak x-show="msg" x-transition class="pointer-events-auto px-4 py-3 rounded-[12px] bg-ink text-white text-[14px] font-semibold shadow-lg flex items-center gap-2">{!! icon('check', 'w-5 h-5 text-accent') !!}<span x-text="msg"></span></div>
</div>
</body>
</html>
