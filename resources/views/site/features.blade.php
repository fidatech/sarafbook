<x-site-layout :title="__('Features')">
    <x-site.head :eyebrow="__('Features')" :title="__('Every part of the sarafi\'s work has its own full page.')"
                 :text="__('The pictures below are taken from the system itself, with sample data. Open any of them to see it in full size.')">
        <nav class="mt-8 flex flex-wrap gap-2" aria-label="{{ __('Sections') }}">
            @foreach ([['accounts', __('Accounts')], ['entries', __('Credit and debit')], ['exchange', __('Exchange')], ['hawala', __('Hawala')], ['expenses', __('Expenses')], ['phone', __('Phone')], ['users', __('Users')]] as [$a, $l])
                <a href="#{{ $a }}" class="inline-flex items-center h-11 px-4 rounded-full border border-line bg-white text-[14.5px] font-semibold hover:border-brand">{{ $l }}</a>
            @endforeach
        </nav>
    </x-site.head>

    <x-site.part id="accounts" :eyebrow="__('Accounts')" :title="__('Customers, sarafs and banks, with the balance of each currency in its own column.')" shot="accounts"
                 :text="__('Find any account by name, number or phone. Green means you owe the account, red means the account owes you.')"
                 :points="[__('Any number of accounts and currencies'), __('A WhatsApp number with the country code for each customer'), __('An account with history is closed, never lost')]">
        <div class="grid lg:grid-cols-2 gap-x-14 gap-y-6 mt-16">
            <h3 class="site-h2 !text-[26px]">{{ __('A statement that reads like a bank statement.') }}</h3>
            <p class="site-lead">{{ __('All currencies together with a running balance for each, or one currency alone. Credit, debit, transfer and exchange for the account without leaving the page. PDF, Excel and print.') }}</p>
        </div>
        <x-site.shot name="statement" :alt="__('Account statement')" class="mt-10" />
    </x-site.part>

    <x-site.part id="entries" tint :eyebrow="__('Credit and debit')" :title="__('An entry takes a few seconds.')" shot="entry"
                 :text="__('Pick the account, type the amount, choose the currency. Through the cash or not. You see the balance before and after, before you save.')"
                 :points="[__('Several entries at once on one page'), __('A printed slip for any entry'), __('A WhatsApp message to the customer with the new balance')]">
        <div class="grid lg:grid-cols-2 gap-x-14 gap-y-6 mt-16">
            <h3 class="site-h2 !text-[26px]">{{ __('The journal: everything that was entered, and by whom.') }}</h3>
            <p class="site-lead">{{ __('Today, yesterday and the difference at the top. Search and filter by account, currency, kind and dates; the Excel and PDF follow the same filters.') }}</p>
        </div>
        <x-site.shot name="journal" :alt="__('Journal')" class="mt-10" />
    </x-site.part>

    <x-site.part id="exchange" :eyebrow="__('Exchange')" :title="__('Type the rate the way you say it. The profit is counted for you.')" shot="exchange"
                 :text="__('Buy and sell any pair of currencies, for the cash or for a customer\'s account. Every exchange shows its profit in dollars.')"
                 :points="[__('Today\'s rates one tap away from every page'), __('Rates shown as 1 USD = 66.8 AFN'), __('Exchange inside a customer\'s account')]" />

    <x-site.part id="hawala" tint :eyebrow="__('Hawala')" :title="__('Outgoing, incoming and unpaid hawalas, each with its commission.')" shot="hawala"
                 :text="__('An outgoing hawala is recorded at once. An incoming hawala waits in the unpaid list until you pay it. Filter by dates, currency and saraf.')"
                 :points="[__('Sender, receiver and phone on every hawala'), __('Totals for each currency at the top'), __('A commission report by currency and saraf')]" />

    <x-site.part id="expenses" :eyebrow="__('Expenses')" :title="__('Know where the money of the office goes.')" shot="expenses"
                 :text="__('Rent, salaries, electricity or your own types, in any currency. The month is added up in dollars and shown by type.')" />

    <section id="phone" class="scroll-mt-20 bg-brand text-white">
        <div class="site-wrap pt-16 lg:pt-20 grid md:grid-cols-2 gap-12 items-end">
            <div class="pb-16 lg:pb-20">
                <p class="text-[14px] font-bold text-accent mb-3.5">{{ __('Phone') }}</p>
                <h2 class="site-h2">{{ __('The whole system on a phone.') }}</h2>
                <p class="mt-5 text-[17.5px] leading-[2] text-white/85 max-w-[480px]">{{ __('Add it to the home screen and it opens like an app on Android and iPhone. After the first visit each page needs only a few kilobytes, so it works on weak internet.') }}</p>
            </div>
            <x-site.shot name="phone" phone :alt="__('SarafBook on a phone')" class="[&_img]:rounded-b-none [&_img]:border-b-0" />
        </div>
    </section>

    <x-site.part id="users" :eyebrow="__('Users and permissions')" :title="__('Each user sees only what they may.')" shot="roles"
                 :text="__('Owner, manager, cashier and viewer are ready, and you can make your own roles. Every sign-in and every change is written in the audit log with the user and the time.')"
                 :points="[__('Reports of deleted and of edited entries'), __('A notification when a colleague changes an entry'), __('Your logo, phones and address on slips and reports')]">
        <x-site.shot name="audit" :alt="__('Audit log')" class="mt-10" />
    </x-site.part>

    <x-site.cta />
</x-site-layout>
