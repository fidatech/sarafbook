@php $wa = config('atlas.support_whatsapp'); $trial = (int) config('atlas.trial_days'); @endphp
<x-site-layout>
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-gradient-to-b from-[#EAF2F4] to-white">
        <svg class="absolute inset-0 w-full h-full opacity-[.35]" aria-hidden="true"><defs><pattern id="hg" width="32" height="32" patternUnits="userSpaceOnUse"><path d="M0 16h32M16 0v32" stroke="#CADCE1" stroke-width="1"/></pattern></defs><rect width="100%" height="100%" fill="url(#hg)"/></svg>
        <div class="relative max-w-[1180px] mx-auto px-4 lg:px-6 pt-12 lg:pt-20 pb-14 lg:pb-24 grid lg:grid-cols-[1.1fr_.9fr] gap-10 lg:gap-14 items-center">
            <div>
                <span class="chip h-8 px-3 bg-accent-soft text-accent-ink text-[13px]">{{ __('For sarafis and exchange offices') }}</span>
                <h1 class="mt-4 font-extrabold text-[34px] sm:text-[44px] lg:text-[52px] leading-[1.15] text-ink">
                    {{ __('Your sarafi\'s accounts,') }} <span class="text-brand">{{ __('exact to the last afghani') }}</span>
                </h1>
                <p class="mt-5 text-[17px] lg:text-[18px] text-muted max-w-[560px] leading-relaxed">
                    {{ __('Credit and debit, currency exchange with profit, hawala, expenses and every customer statement. On the phone and the computer, in Dari, Pashto and English, even on slow internet.') }}
                </p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ url('/register') }}" class="btn-brand h-13 px-6 text-[16px]">{{ __('Start your :n-day free trial', ['n' => $trial]) }}</a>
                    <a href="https://wa.me/{{ $wa }}" class="btn-ghost h-13 px-5 text-[16px]">{!! icon('whatsapp') !!} {{ __('Ask on WhatsApp') }}</a>
                </div>
                <p class="mt-3 text-[13px] text-muted">{{ __('No card needed. Your own system in one minute.') }}</p>
            </div>

            {{-- Phone mock-up, drawn in HTML (no images to download) --}}
            <div class="relative mx-auto w-full max-w-[340px]" aria-hidden="true">
                <div class="absolute -inset-6 bg-brand/10 blur-3xl rounded-full"></div>
                <div class="relative rounded-[40px] bg-ink p-3 shadow-[0_30px_60px_rgba(14,74,92,.30)]">
                    <div class="rounded-[30px] bg-page overflow-hidden">
                        <div class="px-4 pt-5 pb-3 flex items-center justify-between">
                            <span class="w-8 h-8 rounded-xl bg-brand text-white font-extrabold flex items-center justify-center text-[13px]">ک</span>
                            <span class="font-extrabold text-[14px]">{{ __('Home') }}</span>
                            <span class="w-8 h-8 rounded-xl bg-white border border-line flex items-center justify-center relative">{!! icon('bell', 'w-4 h-4') !!}<span class="absolute -top-1 -end-1 w-4 h-4 rounded-full bg-debit text-white text-[9px] font-bold flex items-center justify-center">3</span></span>
                        </div>
                        <div class="mx-3 rounded-[20px] bg-brand text-white p-4">
                            <div class="text-[11px] text-white/70">{{ __('Cash in hand') }}</div>
                            <div class="grid grid-cols-2 gap-2 mt-2">
                                <div class="rounded-xl bg-white/10 p-2.5"><div class="text-[10px] text-white/70">{{ __('Dollar') }}</div><div class="num font-extrabold text-[17px]">48,250 <span class="text-accent text-[10px]">USD</span></div></div>
                                <div class="rounded-xl bg-white/10 p-2.5"><div class="text-[10px] text-white/70">{{ __('Afghani') }}</div><div class="num font-extrabold text-[17px]">1,320,500 <span class="text-accent text-[10px]">AFN</span></div></div>
                            </div>
                        </div>
                        <div class="grid grid-cols-4 gap-1.5 mx-3 mt-3">
                            @foreach ([['up', 'credit', __('Credit')], ['down', 'debit', __('Debit')], ['exchange', 'brand', __('Exchange')], ['send', 'accent', __('Hawala')]] as [$i, $tone, $l])
                                <div class="rounded-xl bg-white border border-line py-2 flex flex-col items-center gap-1"><x-tone-icon :icon="$i" :tone="$tone" size="w-7 h-7" /><span class="text-[10px] font-bold">{{ $l }}</span></div>
                            @endforeach
                        </div>
                        <div class="m-3 rounded-[16px] bg-white border border-line overflow-hidden text-[12px]">
                            @foreach ([[true, __('Haji Kamal'), '+12,500', 'AFN'], [false, __('Dubai Saraf'), '−3,000', 'USD'], [true, __('Walk-in customer'), '+700', 'USD']] as [$up, $n, $a, $c])
                                <div class="flex items-center gap-2 px-3 py-2 border-b border-divider last:border-0">
                                    <span class="w-7 h-7 rounded-lg {{ $up ? 'bg-credit-soft text-credit' : 'bg-debit-soft text-debit' }} font-extrabold flex items-center justify-center">{{ $up ? '↑' : '↓' }}</span>
                                    <span class="flex-1 font-bold truncate">{{ $n }}</span>
                                    <span class="num font-extrabold {{ $up ? 'text-credit' : 'text-debit' }}">{{ $a }} <span class="text-[9px]">{{ $c }}</span></span>
                                </div>
                            @endforeach
                        </div>
                        <div class="h-12 bg-white border-t border-line grid grid-cols-5 items-center text-muted">
                            @foreach (['home', 'users', 'plus', 'send', 'more'] as $i)
                                <span class="flex justify-center">@if ($i === 'plus')<span class="w-9 h-9 -mt-5 rounded-xl bg-brand text-white flex items-center justify-center">{!! icon('plus', 'w-5 h-5') !!}</span>@else{!! icon($i, 'w-5 h-5') !!}@endif</span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Proof strip --}}
    <section class="border-y border-line bg-white">
        <div class="max-w-[1180px] mx-auto px-4 lg:px-6 py-6 grid grid-cols-2 lg:grid-cols-4 gap-4 text-center">
            @foreach ([['20+', __('sarafis on our earlier system')], ['3', __('languages: Dari, Pashto, English')], ['20 kbps', __('enough to work')], ['1', __('own database per company')]] as [$big, $small])
                <div><div class="num font-extrabold text-[24px] text-brand">{{ $big }}</div><div class="text-[13px] text-muted">{{ $small }}</div></div>
            @endforeach
        </div>
    </section>

    {{-- Features --}}
    <section id="features" class="max-w-[1180px] mx-auto px-4 lg:px-6 py-16 lg:py-24">
        <div class="max-w-[640px]">
            <h2 class="font-extrabold text-[28px] lg:text-[36px]">{{ __('Everything a sarafi does in a day') }}</h2>
            <p class="mt-3 text-muted text-[16px]">{{ __('Built with sarafis over seven years, rebuilt from the ground up on a proper double-entry ledger.') }}</p>
        </div>
        <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @php
                $features = [
                    ['journal', 'brand', __('Credit and debit'), __('Every entry in seconds, through the cash or not. Edit and delete with full history.')],
                    ['users', 'brand', __('Accounts and statements'), __('Customers, sarafs and banks, each with a running balance in every currency.')],
                    ['exchange', 'accent', __('Exchange with profit'), __('Type the rate the way you say it. The profit of each exchange is shown in dollars.')],
                    ['send', 'accent', __('Hawala in and out'), __('Commissions, partners, and the list of hawalas waiting to be paid.')],
                    ['chart', 'credit', __('Reports'), __('Cash per currency, debtors and creditors, profit and loss for any period.')],
                    ['bell', 'debit', __('Notifications'), __('Know when a colleague adds, edits or deletes an entry, and when a hawala arrives.')],
                    ['lock', 'brand', __('Users and permissions'), __('Owner, manager, cashier, viewer, or your own roles. Each user sees only what they may.')],
                    ['whatsapp', 'credit', __('Print, Excel, WhatsApp'), __('Send a customer their balance on WhatsApp, or print the statement.')],
                ];
            @endphp
            @foreach ($features as [$i, $tone, $t, $d])
                <div class="rounded-[20px] border border-line bg-white p-5 hover:shadow-[0_10px_30px_rgba(20,36,43,.08)] transition-shadow">
                    <x-tone-icon :icon="$i" :tone="$tone" size="w-11 h-11" />
                    <h3 class="mt-4 font-extrabold text-[16px]">{{ $t }}</h3>
                    <p class="mt-1.5 text-[14px] text-muted leading-relaxed">{{ $d }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Old system --}}
    <section id="migrate" class="bg-page border-y border-line">
        <div class="max-w-[1180px] mx-auto px-4 lg:px-6 py-16 lg:py-20 grid lg:grid-cols-2 gap-10 items-center">
            <div>
                <span class="chip h-8 px-3 bg-credit-soft text-credit-ink text-[13px]">{{ __('Using our earlier sarafi system?') }}</span>
                <h2 class="mt-4 font-extrabold text-[28px] lg:text-[34px]">{{ __('Move over with every balance exactly as it is') }}</h2>
                <p class="mt-3 text-muted text-[16px] leading-relaxed">{{ __('We bring all your accounts, entries, exchanges, hawalas and users. Then every account balance and every statement line is compared with the old system. If even one figure differs, nothing changes.') }}</p>
                <ul class="mt-5 space-y-2 text-[15px]">
                    @foreach ([__('Same emails and passwords for your users'), __('Deleted entries kept in the history'), __('Your old data stays safe in a backup')] as $li)
                        <li class="flex items-center gap-2">{!! icon('check', 'w-5 h-5 text-credit') !!} {{ $li }}</li>
                    @endforeach
                </ul>
                <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode(__('I want to move my sarafi to SarafBook')) }}" class="btn-credit mt-6">{!! icon('whatsapp') !!} {{ __('Ask us to move you') }}</a>
            </div>
            <div class="rounded-[22px] bg-white border border-line p-5 space-y-2.5" aria-hidden="true">
                @foreach ([__('Account balances'), __('Cash per currency'), __('Statement lines and running balances'), __('Deleted entries'), __('Hawalas and exchanges'), __('Users and passwords')] as $c)
                    <div class="flex items-center gap-3 rounded-xl bg-page px-3.5 py-3">
                        <x-tone-icon icon="check" tone="credit" size="w-8 h-8" />
                        <span class="flex-1 font-semibold text-[14px]">{{ $c }}</span>
                        <span class="text-[12px] font-bold text-credit">{{ __('identical') }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- How it starts --}}
    <section class="max-w-[1180px] mx-auto px-4 lg:px-6 py-16 lg:py-20">
        <h2 class="font-extrabold text-[28px] lg:text-[34px] text-center">{{ __('Start in three steps') }}</h2>
        <div class="mt-10 grid md:grid-cols-3 gap-4">
            @foreach ([[__('Sign up'), __('Choose your address, like kabul.sarafbook.com. Your system is ready in a minute.')], [__('Add your accounts'), __('Customers, partners and your opening balances. Invite your cashiers.')], [__('Work'), __('Credit, debit, exchange and hawala from the phone or the computer.')]] as $n => [$t, $d])
                <div class="rounded-[20px] border border-line p-6">
                    <span class="w-10 h-10 rounded-full bg-brand text-white font-extrabold flex items-center justify-center num">{{ $n + 1 }}</span>
                    <h3 class="mt-4 font-extrabold text-[17px]">{{ $t }}</h3>
                    <p class="mt-1.5 text-[14px] text-muted">{{ $d }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Pricing --}}
    <section id="pricing" class="bg-page border-y border-line">
        <div class="max-w-[1180px] mx-auto px-4 lg:px-6 py-16 lg:py-20">
            <h2 class="font-extrabold text-[28px] lg:text-[34px] text-center">{{ __('Simple pricing') }}</h2>
            <p class="mt-2 text-center text-muted">{{ __(':n days free, then one price per company. Every feature included.', ['n' => $trial]) }}</p>
            <div class="mt-10 flex flex-wrap justify-center gap-4">
                @forelse ($plans as $p)
                    <div class="w-full sm:w-[320px] rounded-[22px] bg-white border {{ $loop->first ? 'border-brand ring-2 ring-brand/20' : 'border-line' }} p-6">
                        <div class="font-extrabold text-[18px]">{{ $p->name }}</div>
                        <div class="mt-3"><span class="num font-extrabold text-[36px]">{{ money($p->price) }}</span> <span class="text-muted font-semibold">{{ $p->currency }} / {{ __('per.'.$p->period) }}</span></div>
                        <ul class="mt-5 space-y-2 text-[14px]">
                            <li class="flex gap-2">{!! icon('check', 'w-5 h-5 text-credit shrink-0') !!} {{ $p->max_users ? __('Up to :n users', ['n' => $p->max_users]) : __('Unlimited users') }}</li>
                            <li class="flex gap-2">{!! icon('check', 'w-5 h-5 text-credit shrink-0') !!} {{ __('All currencies and accounts') }}</li>
                            <li class="flex gap-2">{!! icon('check', 'w-5 h-5 text-credit shrink-0') !!} {{ __('Exchange, hawala, reports') }}</li>
                            <li class="flex gap-2">{!! icon('check', 'w-5 h-5 text-credit shrink-0') !!} {{ __('Support on WhatsApp') }}</li>
                        </ul>
                        <a href="{{ url('/register') }}" class="btn-brand w-full mt-6">{{ __('Start free') }}</a>
                    </div>
                @empty
                    <div class="w-full max-w-[460px] rounded-[22px] bg-white border border-brand ring-2 ring-brand/20 p-7 text-center">
                        <div class="font-extrabold text-[20px]">{{ __('One plan, everything included') }}</div>
                        <p class="mt-2 text-muted">{{ __('Unlimited accounts and currencies, exchange, hawala, reports, users and support. Ask us for the price for your office.') }}</p>
                        <div class="mt-6 flex flex-col sm:flex-row gap-2 justify-center">
                            <a href="{{ url('/register') }}" class="btn-brand">{{ __('Start your :n-day free trial', ['n' => $trial]) }}</a>
                            <a href="https://wa.me/{{ $wa }}" class="btn-ghost">{!! icon('whatsapp') !!} {{ __('Ask the price') }}</a>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section id="faq" class="max-w-[820px] mx-auto px-4 lg:px-6 py-16 lg:py-20">
        <h2 class="font-extrabold text-[28px] lg:text-[34px] text-center">{{ __('Questions') }}</h2>
        <div class="mt-8 space-y-3">
            @foreach ([
                [__('Is my data safe and private?'), __('Every company has its own database. Only your users can sign in, and every change is recorded with who made it.')],
                [__('Does it work with weak internet?'), __('Yes. After the first visit the app is kept on the phone, and each page needs only a few kilobytes.')],
                [__('Can I use it on my phone?'), __('Yes, it works like an app on Android and iPhone, and you can add it to the home screen.')],
                [__('Which currencies can I use?'), __('Any: dollar, afghani, kaldar, euro, dirham, riyal, toman and more. You set the rates.')],
                [__('What happens after the free trial?'), __('Your data stays. Pay to continue, or contact us on WhatsApp.')],
            ] as [$q, $a])
                <details class="group rounded-[16px] border border-line bg-white px-5 py-4">
                    <summary class="cursor-pointer list-none flex items-center justify-between gap-3 font-bold text-[15.5px]">{{ $q }} <span class="text-muted transition-transform group-open:rotate-45 text-[22px] leading-none">+</span></summary>
                    <p class="mt-2 text-[14.5px] text-muted leading-relaxed">{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </section>

    {{-- Final call --}}
    <section class="px-4 lg:px-6 pb-16">
        <div class="max-w-[1180px] mx-auto rounded-[28px] bg-brand text-white px-6 py-12 lg:py-14 text-center relative overflow-hidden">
            <svg class="absolute -top-16 -end-16 w-64 h-64 opacity-[.12]" viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="40" fill="none" stroke="#E8A33D" stroke-width="14"/></svg>
            <h2 class="relative font-extrabold text-[26px] lg:text-[34px]">{{ __('Open your sarafi\'s system today') }}</h2>
            <p class="relative mt-2 text-white/80">{{ __(':n days free. Ready in one minute.', ['n' => $trial]) }}</p>
            <div class="relative mt-6 flex flex-wrap gap-3 justify-center">
                <a href="{{ url('/register') }}" class="btn-accent h-12 px-6 text-[15px]">{{ __('Start free') }}</a>
                <a href="{{ url('/login') }}" class="btn h-12 px-6 text-[15px] bg-white/10 text-white border-white/20 hover:bg-white/20">{{ __('Sign in') }}</a>
            </div>
        </div>
    </section>
</x-site-layout>
