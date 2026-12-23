@php $trial = (int) config('atlas.trial_days'); @endphp
<x-site-layout>
    <x-site.head :eyebrow="__('Sarafi accounting system')" :title="__('Your sarafi\'s books, in order and always at hand.')"
                 :text="__('Customer accounts, currency exchange, hawala and expenses in one place. Every entry shows at once in the balance of each currency and in your final balance in dollars.')">
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ url('/register') }}" class="site-btn site-btn-accent">{{ __('Start your :n-day free trial', ['n' => $trial]) }}</a>
            <a href="{{ url('/features') }}" class="site-btn site-btn-line">{{ __('See the features') }}</a>
        </div>
        <p class="mt-4 text-[14px] text-muted">{{ __('No card needed. Your own system in one minute.') }}</p>
    </x-site.head>

    <div class="max-w-[1200px] mx-auto px-5 lg:px-8 pb-20">
        <x-site.shot name="dashboard" eager :alt="__('Dashboard')" :caption="__('The dashboard: the final balance of each currency on its own card. Green is credit, red is debit.')" />
    </div>

    <x-site.part :eyebrow="__('Journal')" :title="__('Every credit and debit, with the name, the date and the user.')" shot="journal"
                 :text="__('Search by amount, description, account or date. Filter by currency and kind of entry. What you see is what goes to PDF and Excel.')"
                 :points="[__('Several entries at once on one page'), __('A WhatsApp message to the customer after each entry'), __('Edit and delete, with every change kept in a report')]">
        <a href="{{ url('/features') }}#entries" class="inline-flex items-center h-11 mt-6 font-bold text-brand hover:underline">{{ __('More about entries') }} →</a>
    </x-site.part>

    <x-site.part tint :eyebrow="__('Balance sheet')" :title="__('One final figure in dollars, positive or negative.')" shot="balance"
                 :text="__('The balance of the accounts, the unpaid hawalas and the cash in the till, one column for each currency. Change a rate on the page and see the result at once.')">
        <a href="{{ url('/reporting') }}" class="inline-flex items-center h-11 mt-6 font-bold text-brand hover:underline">{{ __('See all the reports') }} →</a>
    </x-site.part>

    <section class="border-t border-line">
        <div class="site-wrap py-16 lg:py-24">
            <h2 class="site-h2 max-w-[640px]">{{ __('Everything a sarafi does in a day') }}</h2>
            <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-4 border-t border-line">
                @foreach ([
                    ['accounts', __('Accounts and statements'), __('Customers, sarafs and banks, each with a running balance in every currency.')],
                    ['entries', __('Credit and debit'), __('Every entry in seconds, through the cash or not. Edit and delete with full history.')],
                    ['exchange', __('Exchange with profit'), __('Type the rate the way you say it. The profit of each exchange is shown in dollars.')],
                    ['hawala', __('Hawala in and out'), __('Commissions, partners, and the list of hawalas waiting to be paid.')],
                    ['expenses', __('Expenses'), __('The costs of the office by type, in any currency, valued in dollars.')],
                    ['phone', __('Phone and computer'), __('Works like an app on the phone, even on slow internet.')],
                    ['users', __('Users and permissions'), __('Owner, manager, cashier, viewer, or your own roles. Each user sees only what they may.')],
                    ['users', __('Print, Excel, WhatsApp'), __('Send a customer their balance on WhatsApp, or print the statement.')],
                ] as [$anchor, $t, $d])
                    <a href="{{ url('/features') }}#{{ $anchor }}" class="group block py-6 pe-6 border-b border-line">
                        <div class="font-bold text-[17px] group-hover:text-brand">{{ $t }}</div>
                        <p class="mt-2 text-[15px] leading-[1.9] text-muted">{{ $d }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="bg-brand text-white">
        <div class="site-wrap pt-16 lg:pt-20 grid md:grid-cols-2 gap-12 items-end">
            <div class="pb-16 lg:pb-20">
                <h2 class="site-h2">{{ __('In your pocket too.') }}</h2>
                <p class="mt-5 text-[17.5px] leading-[2] text-white/85 max-w-[480px]">{{ __('It opens on the phone like an app and keeps working on slow internet. Dari, Pashto and English; Shamsi, Qamari or Gregorian dates. Each user picks their own.') }}</p>
            </div>
            <x-site.shot name="phone" phone :alt="__('SarafBook on a phone')" class="[&_img]:rounded-b-none [&_img]:border-b-0" />
        </div>
    </section>

    <section>
        <div class="site-wrap py-16 lg:py-24">
            <h2 class="site-h2">{{ __('Start in three steps') }}</h2>
            <div class="mt-10 grid md:grid-cols-3 gap-8">
                @foreach ([[__('Sign up'), __('Choose your address, like kabul.sarafbook.com. Your system is ready in a minute.')], [__('Add your accounts'), __('Customers, partners and your opening balances. Invite your cashiers.')], [__('Work'), __('Credit, debit, exchange and hawala from the phone or the computer.')]] as $i => [$t, $d])
                    <div class="border-t-2 border-brand pt-5">
                        <div class="num text-[34px] font-light text-brand">{{ $i + 1 }}</div>
                        <h3 class="mt-1 font-bold text-[19px]">{{ $t }}</h3>
                        <p class="mt-2 text-[15.5px] leading-[1.95] text-muted">{{ $d }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section id="pricing" class="border-t border-line">
        <div class="site-wrap py-16 lg:py-24 grid lg:grid-cols-2 gap-12 items-start">
            <div>
                <p class="site-eyebrow">{{ __('Pricing') }}</p>
                <h2 class="site-h1 !text-[clamp(30px,4.4vw,46px)]">{{ __('One price. No surprises.') }}</h2>
                <p class="site-lead mt-5">{{ __('Every feature is included. Try it free first, then pay once to start and a small amount each year for the server.') }}</p>
                <a href="{{ url('/pricing') }}" class="inline-flex items-center h-11 mt-4 font-bold text-brand hover:underline">{{ __('What is included') }} →</a>
            </div>
            <x-site.price />
        </div>
    </section>

    <x-site.cta />
</x-site-layout>
