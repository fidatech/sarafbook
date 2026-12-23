@php $trial = (int) config('atlas.trial_days'); @endphp
<x-site-layout>
    <section class="relative overflow-hidden">
        <div class="pointer-events-none absolute -end-20 -top-16 w-[240px] h-[240px] lg:w-[560px] lg:h-[560px] rounded-full bg-[#ffe9c2]" aria-hidden="true"></div>
        <div class="pointer-events-none absolute bottom-4 end-[44%] hidden lg:block w-40 h-40 rounded-full bg-[#d7f2e5]" aria-hidden="true"></div>
        <div class="site-wrap relative grid lg:grid-cols-12 gap-x-8 gap-y-9 items-center pt-6 lg:pt-10 pb-10 lg:pb-14">
            <div class="lg:col-span-5">
                <p class="site-eyebrow">{{ __('Sarafi accounting system') }}</p>
                <h1 class="site-h1">{{ __('Your sarafi\'s books, in order and always at hand.') }}</h1>
                <p class="site-lead mt-5">{{ __('Customer accounts, currency exchange, hawala and expenses in one place. Every entry shows at once in the balance of each currency and in your final balance in dollars.') }}</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ url('/register') }}" class="site-btn site-btn-dark">{{ __('Start your :n-day free trial', ['n' => $trial]) }}</a>
                    <a href="{{ url('/features') }}" class="site-btn site-btn-line">{{ __('See the features') }}</a>
                </div>
                <ul class="mt-6 flex flex-wrap gap-x-5 gap-y-2 text-[14.5px] font-semibold text-ink">
                    @foreach ([__('Dari, Pashto and English'), __('Phone and computer'), __('PDF, Excel and print')] as $f)
                        <li class="flex items-center gap-1.5"><span class="text-credit">{!! icon('check', 'w-[18px] h-[18px]') !!}</span>{{ $f }}</li>
                    @endforeach
                </ul>
            </div>
            <x-site.shot name="dashboard" eager :alt="__('Dashboard')" class="lg:col-span-7" />
        </div>
    </section>

    <section class="site-wrap pb-6">
        <div class="flex flex-wrap items-end justify-between gap-x-14 gap-y-3">
            <h2 class="site-h2 flex-[1_1_360px]">{{ __('Everything a sarafi does in a day') }}</h2>
            <p class="site-lead max-w-md flex-[1_1_320px]">{{ __('The pictures below are taken from the system itself, with sample data. Open any of them to see it in full size.') }}</p>
        </div>
        <div class="mt-7 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach ([
                ['accounts', 'users', '#e3eaff', __('Accounts and statements'), __('Customers, sarafs and banks, each with a running balance in every currency.')],
                ['entries', 'journal', '#e4f6ee', __('Credit and debit'), __('Every entry in seconds, through the cash or not. Edit and delete with full history.')],
                ['exchange', 'exchange', '#fff3d6', __('Exchange with profit'), __('Type the rate the way you say it. The profit of each exchange is shown in dollars.')],
                ['hawala', 'send', '#ffe3ea', __('Hawala in and out'), __('Commissions, partners, and the list of hawalas waiting to be paid.')],
                ['expenses', 'receipt', '#ffe3ea', __('Expenses'), __('The costs of the office by type, in any currency, valued in dollars.')],
                ['phone', 'phone', '#fff3d6', __('Phone and computer'), __('Works like an app on the phone, even on slow internet.')],
                ['users', 'lock', '#e4f6ee', __('Users and permissions'), __('Owner, manager, cashier, viewer, or your own roles. Each user sees only what they may.')],
                ['users', 'print', '#e3eaff', __('Print, Excel, WhatsApp'), __('Send a customer their balance on WhatsApp, or print the statement.')],
            ] as [$anchor, $ic, $tone, $t, $d])
                <a href="{{ url('/features') }}#{{ $anchor }}" class="site-card block p-5">
                    <span class="site-tile" style="background: {{ $tone }}">{!! icon($ic, 'w-6 h-6') !!}</span>
                    <h3 class="mt-4 font-extrabold text-[17px]">{{ $t }}</h3>
                    <p class="mt-1.5 text-[15px] leading-[1.8] font-medium text-muted">{{ $d }}</p>
                </a>
            @endforeach
        </div>
    </section>

    <x-site.part tone="#e4f6ee" :eyebrow="__('Journal')" :title="__('Every credit and debit, with the name, the date and the user.')" shot="journal"
                 :text="__('Search by amount, description, account or date. Filter by currency and kind of entry. What you see is what goes to PDF and Excel.')"
                 :points="[__('Several entries at once on one page'), __('A WhatsApp message to the customer after each entry'), __('Edit and delete, with every change kept in a report')]">
        <a href="{{ url('/features') }}#entries" class="inline-flex items-center h-11 mt-4 font-extrabold text-brand hover:underline">{{ __('More about entries') }} <span class="ms-1 rtl:rotate-180">→</span></a>
    </x-site.part>

    <x-site.part flip tone="#fff3d6" :eyebrow="__('Balance sheet')" :title="__('One final figure in dollars, positive or negative.')" shot="balance"
                 :text="__('The balance of the accounts, the unpaid hawalas and the cash in the till, one column for each currency. Change a rate on the page and see the result at once.')">
        <a href="{{ url('/reporting') }}" class="inline-flex items-center h-11 mt-4 font-extrabold text-brand hover:underline">{{ __('See all the reports') }} <span class="ms-1 rtl:rotate-180">→</span></a>
    </x-site.part>

    <section class="site-wrap py-3">
        <div class="relative overflow-hidden rounded-[28px] bg-[#101a33] text-white grid md:grid-cols-2 gap-10 items-end px-6 sm:px-12 pt-10 sm:pt-12">
            <div class="pointer-events-none absolute -end-10 -top-16 w-56 h-56 rounded-full bg-[#2f5bea]/40" aria-hidden="true"></div>
            <div class="relative pb-10 sm:pb-12 self-center">
                <h2 class="site-h2 !text-white">{{ __('In your pocket too.') }}</h2>
                <p class="mt-4 text-[17px] leading-[1.9] font-medium text-white/85 max-w-[480px]">{{ __('It opens on the phone like an app and keeps working on slow internet. Dari, Pashto and English; Shamsi, Qamari or Gregorian dates. Each user picks their own.') }}</p>
            </div>
            <x-site.shot name="phone" phone :alt="__('SarafBook on a phone')" class="relative [&_img]:rounded-b-none [&_img]:border-b-0 [&_img]:shadow-none max-h-[420px] overflow-hidden" />
        </div>
    </section>

    <section class="site-wrap py-10 lg:py-14">
        <h2 class="site-h2">{{ __('Start in three steps') }}</h2>
        <div class="mt-7 grid md:grid-cols-3 gap-4">
            @foreach ([['#fff3d6', __('Sign up'), __('Choose your address, like kabul.sarafbook.com. Your system is ready in a minute.')], ['#e4f6ee', __('Add your accounts'), __('Customers, partners and your opening balances. Invite your cashiers.')], ['#e3eaff', __('Work'), __('Credit, debit, exchange and hawala from the phone or the computer.')]] as $i => [$tone, $t, $d])
                <div class="rounded-[24px] p-6 sm:p-7" style="background: {{ $tone }}">
                    <div class="num w-11 h-11 rounded-full bg-white text-ink font-extrabold text-[19px] inline-flex items-center justify-center">{{ $i + 1 }}</div>
                    <h3 class="mt-4 font-extrabold text-[19px]">{{ $t }}</h3>
                    <p class="mt-1.5 text-[15.5px] leading-[1.85] font-medium text-[#33405e]">{{ $d }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section id="pricing" class="site-wrap pb-4 grid lg:grid-cols-2 gap-x-12 gap-y-9 items-center">
        <div>
            <p class="site-eyebrow">{{ __('Pricing') }}</p>
            <h2 class="site-h2">{{ __('One price. No surprises.') }}</h2>
            <p class="site-lead mt-4">{{ __('Every feature is included. Try it free first, then pay once to start and a small amount each year for the server.') }}</p>
            <a href="{{ url('/pricing') }}" class="inline-flex items-center h-11 mt-3 font-extrabold text-brand hover:underline">{{ __('What is included') }} <span class="ms-1 rtl:rotate-180">→</span></a>
        </div>
        <x-site.price />
    </section>

    <x-site.cta />
</x-site-layout>
