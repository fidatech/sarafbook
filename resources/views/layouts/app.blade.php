@php
    use App\Support\Nav;
    use App\Http\Middleware\SetLocale;
    $rtl = SetLocale::isRtl();
    $company = setting('company_name', tenant('name'));
    $user = auth()->user();
    $pendingIn = \Illuminate\Support\Facades\Cache::remember('tenant:'.tenant('id').':pending_in', 60, fn () => \App\Models\Hawala::where('direction', 'in')->where('status', 'pending')->count());
    $pageTitle = $title ?? __('Home');
    $quick = array_filter(Nav::quick(), fn ($q) => $user->can($q['can']));
    $showQuick = request()->routeIs('dashboard');
    $tree = Nav::tree($pendingIn);
    $subnav = collect($tree)->first(fn ($i) => isset($i['children']) && $i['open']);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}" data-msg-error="{{ __('That did not work. Please try again.') }}" data-msg-offline="{{ __('No internet. Check your connection and try again.') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0E4A5C">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }} · {{ $company }}</title>
    <link rel="manifest" href="{{ route('manifest') }}">
    <link rel="icon" href="{{ company_logo_url() ?? '/img/icon.svg' }}">
    <link rel="apple-touch-icon" href="/img/icon-192.png">
    <link rel="preload" href="/fonts/vazirmatn-arabic.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh" x-data="{ drawer: false }" x-on:keydown.window.ctrl.k.prevent="$refs.search?.focus()" x-on:keydown.window.escape="drawer = false">
<a href="#main" class="skip-link">{{ __('Skip to the content') }}</a>

{{-- Sidebar: short list of places; reports and administration live on their own pages --}}
<aside id="sidebar" class="fixed inset-y-0 start-0 z-50 w-[264px] bg-white border-e border-[#E9EDF3] flex flex-col transition-transform print:hidden
              max-lg:translate-x-[calc(100%*var(--dir))] lg:translate-x-0"
       :class="drawer && 'max-lg:translate-x-0! shadow-[0_14px_38px_rgba(18,28,45,.18)]'" style="--dir: {{ $rtl ? 1 : -1 }}" aria-label="{{ __('Menu') }}">
    <a href="{{ route('dashboard') }}" wire:navigate.hover class="brand-stacked shrink-0" title="{{ $company }}">
        <span class="brand-mark"><x-company-badge :name="$company" size="w-16 h-16" text="text-[26px]" /></span>
        <span class="brand-name">{{ $company }}</span>
    </a>
    <div class="flex-1 overflow-y-auto pt-1 pb-5" style="scrollbar-width: thin">
        {{-- phone drawer: who is signed in --}}
        <a href="{{ route('profile') }}" wire:navigate.hover class="lg:hidden flex items-center gap-3 mx-4 mt-2 mb-1 p-3 rounded-[16px] bg-[#F3F7F8]">
            <span class="w-11 h-11 rounded-full bg-brand-soft text-brand font-extrabold flex items-center justify-center shrink-0">{{ mb_substr($user->name, 0, 1) }}</span>
            <span class="min-w-0"><strong class="block text-[14px] truncate">{{ $user->name }}</strong><small class="block text-[12px] text-muted truncate" dir="ltr">{{ $user->email }}</small></span>
        </a>
        <ul class="sidebar-menu">
            @foreach ($tree as $item)
                @if (isset($item['heading']))
                    <li class="menu-heading"><span>{{ $item['heading'] }}</span></li>
                @elseif (isset($item['children']))
                    {{-- one line in the menu; its pages are the tabs at the top of the page --}}
                    <li class="menu-item {{ $item['open'] ? 'active' : '' }}">
                        <a class="menu-link" href="{{ $item['children'][0]['url'] }}" wire:navigate.hover @if ($item['open']) aria-current="page" @endif>
                            <span class="menu-icon">{!! fa($item['icon']) !!}</span><span class="menu-text">{{ $item['label'] }}</span>
                            @if (! empty($item['badge']))<span class="menu-badge num">{{ $item['badge'] }}</span>@endif
                        </a>
                    </li>
                @elseif (isset($item['children']))
                    <li class="menu-item has-sub" x-data="{ open: {{ $item['open'] ? 'true' : 'false' }} }">
                        <button type="button" class="menu-link" @click="open = !open" :aria-expanded="open" aria-controls="menu-{{ $loop->index }}">
                            <span class="menu-icon">{!! fa($item['icon']) !!}</span><span class="menu-text">{{ $item['label'] }}</span>
                            @if (! empty($item['badge']))<span class="menu-badge num">{{ $item['badge'] }}</span>@endif
                            {!! fa('chevron-right', 'menu-arrow') !!}
                        </button>
                        <ul class="menu-sub" id="menu-{{ $loop->index }}" x-show="open" @if (! $item['open']) x-cloak @endif x-collapse.duration.200ms>
                            @foreach ($item['children'] as $child)
                                <li><a class="menu-sublink {{ $child['current'] ? 'active' : '' }}" href="{{ $child['url'] }}" wire:navigate.hover @if ($child['current']) aria-current="page" @endif>{{ $child['label'] }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                @else
                    <li class="menu-item {{ $item['current'] ? 'active' : '' }}">
                        <a class="menu-link" href="{{ $item['url'] }}" wire:navigate.hover @if ($item['current']) aria-current="page" @endif>
                            <span class="menu-icon">{!! fa($item['icon']) !!}</span><span class="menu-text">{{ $item['label'] }}</span>
                            @if (! empty($item['badge']))<span class="menu-badge num">{{ $item['badge'] }}</span>@endif
                        </a>
                    </li>
                @endif
            @endforeach
        </ul>
    </div>
    @can('transactions.create')
        <div class="p-3 border-t border-[#E9EDF3]">
            <a href="{{ route('entries.create') }}" wire:navigate.hover class="btn-accent w-full">{!! fa('plus') !!} {{ __('New entry') }}</a>
        </div>
    @endcan
</aside>
<div x-cloak x-show="drawer" x-transition.opacity class="fixed inset-0 z-40 bg-ink/40 lg:hidden" @click="drawer = false"></div>

<div class="lg:ps-[264px] min-h-dvh flex flex-col">
    {{-- Top bar --}}
    <header class="sticky top-0 z-30 bg-white/92 backdrop-blur border-b border-line print:hidden">
        <div class="h-[64px] flex items-center gap-2.5 px-3 lg:px-6">
                        @isset($back)
                <a href="{{ $back }}" wire:navigate.hover class="icon-btn w-10 h-10 lg:hidden" aria-label="{{ __('Back') }}">{!! icon('back', 'w-5 h-5 '.($rtl ? '' : 'rotate-180')) !!}</a>
            @else
                <button type="button" class="lg:hidden" @click="drawer = true" aria-label="{{ __('Menu') }}"><x-company-badge :name="$company" size="w-9 h-9" text="text-base" /></button>
            @endisset
            <div class="flex-1 min-w-0 lg:hidden">
                <div class="font-extrabold text-[16px] truncate">{{ $pageTitle }}</div>
            </div>

            {{-- search: name, number or phone of an account --}}
            <form action="{{ route('accounts.index') }}" method="GET" class="hidden lg:flex items-center gap-2 w-[300px] h-10 px-3 rounded-[10px] border border-line bg-white text-muted focus-within:border-brand/50">
                {!! icon('search', 'w-[17px] h-[17px]') !!}
                <input x-ref="search" name="q" class="flex-1 min-w-0 bg-transparent outline-none text-[13.5px] text-ink placeholder:text-muted" placeholder="{{ __('Search accounts') }}">
                <span class="flex gap-0.5 text-[10.5px]" dir="ltr"><kbd class="px-1.5 py-0.5 rounded border border-line bg-page">Ctrl</kbd><kbd class="px-1.5 py-0.5 rounded border border-line bg-page">K</kbd></span>
            </form>

            <div class="flex items-center gap-1.5 lg:ms-auto">
                <div data-page-actions class="lg:hidden">{{ $actions ?? '' }}</div>
                <div class="relative hidden sm:block" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" @click="open = !open" class="h-10 px-2.5 rounded-[10px] bg-page hover:bg-brand-soft hover:text-brand flex items-center gap-1.5 text-[12.5px] font-bold" title="{{ __('Language') }}">
                        {!! icon('globe', 'w-[17px] h-[17px]') !!}<span class="uppercase">{{ app()->getLocale() === 'fa' ? 'DA' : strtoupper(app()->getLocale()) }}</span>
                    </button>
                    <div x-cloak x-show="open" x-transition class="absolute end-0 mt-2 w-40 card p-1.5 shadow-[0_14px_38px_rgba(18,28,45,.14)] z-50">
                        @foreach (SetLocale::LOCALES as $code => $label)
                            <a href="{{ route('language', $code) }}" class="block px-3 py-2 rounded-lg text-[13.5px] {{ app()->getLocale() === $code ? 'bg-brand-soft text-brand font-bold' : 'hover:bg-page' }}">{{ $label }}</a>
                        @endforeach
                    </div>
                </div>
                <livewire:tenant.rates />
                @php $calNow = \App\Support\Cal::current(); $calNames = ['gregorian' => __('Gregorian'), 'shamsi' => __('Hijri Shamsi'), 'qamari' => __('Hijri Qamari')]; @endphp
                <div class="relative hidden sm:block" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" @click="open = !open" class="h-10 px-2.5 rounded-[10px] bg-page hover:bg-brand-soft hover:text-brand flex items-center gap-1.5 text-[12.5px] font-bold" title="{{ __('Calendar') }}" :aria-expanded="open">
                        {!! icon('clock', 'w-[17px] h-[17px]') !!}<span class="num" dir="ltr">{{ now()->cal() }}</span>
                    </button>
                    <div x-cloak x-show="open" x-transition class="absolute end-0 mt-2 w-56 card p-1.5 shadow-[0_14px_38px_rgba(18,28,45,.14)] z-50">
                        <div class="px-3 pt-1.5 pb-1 text-[11px] font-extrabold text-muted uppercase">{{ __('Calendar') }}</div>
                        @foreach ($calNames as $code => $label)
                            <a href="{{ route('calendar', $code) }}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-[13.5px] {{ $calNow === $code ? 'bg-brand-soft text-brand font-bold' : 'hover:bg-page' }}">
                                <span>{{ $label }}</span><span class="num text-[12px] opacity-75" dir="ltr">{{ \App\Support\Cal::format(now(), false, $code) }}</span></a>
                        @endforeach
                    </div>
                </div>
                <livewire:tenant.bell />
                <div class="relative hidden lg:block" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" @click="open = !open" class="w-10 h-10 rounded-full bg-brand-soft text-brand font-extrabold flex items-center justify-center" title="{{ $user->name }}">{{ mb_substr($user->name, 0, 1) }}</button>
                    <div x-cloak x-show="open" x-transition class="absolute end-0 mt-2 w-60 card p-1.5 shadow-[0_14px_38px_rgba(18,28,45,.14)] z-50">
                        <div class="flex items-center gap-2.5 px-2.5 py-2">
                            <span class="w-10 h-10 rounded-full bg-brand-soft text-brand font-extrabold flex items-center justify-center">{{ mb_substr($user->name, 0, 1) }}</span>
                            <span class="min-w-0"><span class="block font-bold text-[13.5px] truncate">{{ $user->name }}</span><span class="block text-[12px] text-muted truncate" dir="ltr">{{ $user->email }}</span></span>
                        </div>
                        <div class="h-px bg-divider my-1"></div>
                        <a href="{{ route('profile') }}" wire:navigate.hover class="flex items-center gap-2 px-3 py-2 rounded-lg text-[13.5px] hover:bg-page">{!! icon('users', 'w-4 h-4 text-muted') !!} {{ __('My profile') }}</a>
                        <div class="h-px bg-divider my-1"></div>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-[13.5px] text-debit hover:bg-debit-soft">{!! icon('logout', 'w-4 h-4') !!} {{ __('Sign out') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <div class="hidden items-center gap-2 px-4 py-1.5 text-[12.5px] font-semibold bg-debit-soft text-debit-ink [html[data-offline]_&]:flex">
            {!! icon('offline', 'w-4 h-4') !!} {{ __('No internet. You can look at this page; saving needs a connection.') }}
        </div>
        @if ($subscription && $subscription->isUsable())
            @php $until = $subscription->status === 'trial' ? $subscription->trial_ends_at : $subscription->ends_at; @endphp
            @if ($until && $until->lte(now()->addDays(10)))
                <div class="flex items-center gap-2 px-4 lg:px-6 py-1.5 text-[12.5px] font-semibold bg-accent-soft text-accent-ink">
                    {!! icon('clock', 'w-4 h-4') !!} {{ __('Your subscription ends on :date', ['date' => $until->cal()]) }}
                </div>
            @endif
        @endif
        {{-- The pages of this menu group: a strip of tabs fixed right under the top bar, on every page of the group --}}
        @if ($subnav)
            <x-tab-strip :label="$subnav['label']" :icon="$subnav['icon'] ?? null">
                @foreach ($subnav['children'] as $child)
                    <a href="{{ $child['url'] }}" wire:navigate.hover class="tabs-link" @if ($child['current']) aria-current="page" @endif>{{ $child['label'] }}</a>
                @endforeach
            </x-tab-strip>
        @endif
    </header>

    <main id="main" tabindex="-1" class="flex-1 px-3 lg:px-6 pt-4 lg:pt-5 pb-28 lg:pb-8 w-full max-w-[1320px] mx-auto outline-none">
        {{-- On paper: the company and what this page is --}}
        @unless (request()->routeIs('accounts.show'))
            @php $ph = \App\Models\Setting::list('company_phones') ?: array_filter([setting('company_phone')]); @endphp
            <div class="print-head hidden items-center gap-4 pb-3 mb-4 border-b-2 border-ink">
                <x-company-badge :name="$company" size="w-14 h-14" text="text-2xl" />
                <div class="flex-1"><div class="font-extrabold text-[19px]">{{ $company }}</div>
                    @if (setting('company_address'))<div class="text-[12px]">{{ setting('company_address') }}</div>@endif
                    <div class="text-[12px] num" dir="ltr">{{ implode(' · ', array_filter(array_merge($ph, [setting('company_email')]))) }}</div></div>
                <div class="text-end"><div class="font-extrabold text-[16px]">{{ $pageTitle }}</div><div class="text-[12px] num" dir="ltr">{{ now()->cal(true) }}</div></div>
            </div>
        @endunless
        {{-- Page header (computers): icon, title, path, buttons --}}
        <div class="hidden lg:flex items-center justify-between gap-4 card px-5 py-3.5 mb-5 print:hidden">
            <div class="flex items-center gap-3.5 min-w-0">
                <span class="w-11 h-11 rounded-[12px] bg-brand-soft text-brand flex items-center justify-center shrink-0">{!! icon(Nav::icon(), 'w-5 h-5') !!}</span>
                <div class="min-w-0">
                    <h1 class="font-extrabold text-[19px] leading-tight truncate">{{ $pageTitle }}</h1>
                    <nav class="flex items-center gap-1.5 text-[12.5px] text-muted mt-0.5" aria-label="{{ __('Path') }}">
                        @foreach (Nav::crumbs($pageTitle) as [$label, $url])
                            @if ($url)<a href="{{ $url }}" wire:navigate.hover class="text-brand hover:underline">{{ $label }}</a>@else<span>{{ $label }}</span>@endif
                            @unless ($loop->last)<span class="opacity-50">/</span>@endunless
                        @endforeach
                        @isset($subtitle)<span class="opacity-50">·</span><span class="truncate">{{ $subtitle }}</span>@endisset
                    </nav>
                </div>
            </div>
            <div data-page-actions class="flex items-center gap-2">{{ $actions ?? '' }}</div>
        </div>
        @isset($subtitle)<p class="lg:hidden -mt-1 mb-3 text-[12.5px] text-muted">{{ $subtitle }}</p>@endisset

        @foreach ($announcements ?? [] as $an)
            <div x-data="{ hide: localStorage.getItem('an{{ $an->id }}') }" x-show="!hide" class="mb-4 flex items-start gap-3 px-4 py-3 rounded-[12px] border {{ ['info' => 'bg-brand-soft border-brand/20 text-brand', 'warning' => 'bg-accent-soft border-accent/40 text-accent-ink', 'danger' => 'bg-debit-soft border-debit/30 text-debit-ink'][$an->level] ?? '' }} print:hidden">
                {!! icon('bell', 'w-5 h-5 shrink-0 mt-0.5') !!}
                <div class="flex-1 min-w-0"><div class="font-extrabold text-[14px]">{{ $an->title }}</div><div class="text-[13px] whitespace-pre-line">{{ $an->body }}</div></div>
                <button type="button" class="shrink-0 opacity-70 hover:opacity-100" @click="hide = true; try { localStorage.setItem('an{{ $an->id }}', 1) } catch (e) {}" aria-label="{{ __('Close') }}">{!! icon('x', 'w-4 h-4') !!}</button>
            </div>
        @endforeach
        @if (session('ok'))
            <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show" x-transition
                 class="mb-4 flex items-center gap-2 px-4 py-3 rounded-[12px] bg-credit-soft text-credit-ink font-semibold text-[14px]">
                {!! icon('check') !!} {{ session('ok') }}
            </div>
        @endif
        {{ $slot }}
    </main>

    <footer class="hidden lg:flex justify-between px-6 py-3.5 border-t border-line bg-white text-[12.5px] text-muted print:hidden">
        <span>© {{ date('Y') }} {{ $company }}</span>
        <span>{{ __('SarafBook') }} · <a href="https://fida.af" target="_blank" rel="noopener" class="hover:text-brand">{{ __('Fida Technologies') }}</a></span>
    </footer>
</div>

{{-- Toasts from Livewire actions --}}
<div x-data="{ msg: '' }" x-on:toast.window="msg = $event.detail.message; clearTimeout(window.__t); window.__t = setTimeout(() => msg = '', 3500)"
     class="fixed z-[60] inset-x-0 bottom-[84px] lg:bottom-6 flex justify-center pointer-events-none px-4 print:hidden" role="status" aria-live="polite">
    <div x-cloak x-show="msg" x-transition class="pointer-events-auto px-4 py-3 rounded-[12px] bg-ink text-white text-[14px] font-semibold shadow-lg flex items-center gap-2">
        {!! icon('check', 'w-5 h-5 text-accent') !!}<span x-text="msg"></span>
    </div>
</div>

{{-- Phone tab bar --}}
<nav class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-line pb-[env(safe-area-inset-bottom)] print:hidden" aria-label="{{ __('Main') }}">
    <div class="grid grid-cols-5 items-end h-[62px] px-1">
        <a href="{{ route('dashboard') }}" wire:navigate.hover class="tab-link pb-2" @if (request()->routeIs('dashboard')) aria-current="page" @endif>{!! icon('home', 'w-[22px] h-[22px]') !!}{{ __('Home') }}</a>
        <a href="{{ route('accounts.index') }}" wire:navigate.hover class="tab-link pb-2" @if (request()->routeIs('accounts.*')) aria-current="page" @endif>{!! icon('users', 'w-[22px] h-[22px]') !!}{{ __('Accounts') }}</a>
        <div class="flex justify-center">
            @can('transactions.create')
                <a href="{{ route('entries.create') }}" wire:navigate.hover class="-mt-5 w-14 h-14 rounded-[18px] bg-brand text-white flex items-center justify-center shadow-[0_6px_16px_rgba(14,74,92,.35)] ring-4 ring-page" aria-label="{{ __('New entry') }}">{!! icon('plus', 'w-7 h-7') !!}</a>
            @endcan
        </div>
        @can('reports.view')
            <a href="{{ route('reports') }}" wire:navigate.hover class="tab-link pb-2" @if (request()->routeIs('reports', 'reports.*')) aria-current="page" @endif>{!! icon('chart', 'w-[22px] h-[22px]') !!}{{ __('Reports') }}</a>
        @else
            <a href="{{ route('journal') }}" wire:navigate.hover class="tab-link pb-2" @if (request()->routeIs('journal')) aria-current="page" @endif>{!! icon('journal', 'w-[22px] h-[22px]') !!}{{ __('Journal') }}</a>
        @endcan
        <a href="{{ route('more') }}" wire:navigate.hover class="tab-link pb-2 relative" @if (request()->routeIs('more', 'administration', 'settings.*', 'journal', 'exchanges.*', 'hawalas.*', 'expenses.*', 'profile', 'notifications')) aria-current="page" @endif>
            {!! icon('more', 'w-[22px] h-[22px]') !!}{{ __('More') }}
            @if ($pendingIn)<span class="absolute top-1 start-1/2 ms-2 w-2.5 h-2.5 rounded-full bg-accent ring-2 ring-white"></span>@endif
        </a>
    </div>
</nav>
</body>
</html>
