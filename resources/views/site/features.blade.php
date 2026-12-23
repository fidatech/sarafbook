<x-site-layout :title="__('Features')">
    <x-site.head :eyebrow="__('Features')" :title="__('Every part of the sarafi\'s work has its own full page.')"
                 :text="__('The pictures below are taken from the system itself, with sample data. Open any of them to see it in full size.')" />

    <nav class="sticky top-[68px] z-30 bg-page/95 backdrop-blur" aria-label="{{ __('Sections') }}">
        <div class="site-wrap py-2.5 flex gap-2 overflow-x-auto whitespace-nowrap [scrollbar-width:none]">
            @foreach ([['accounts', __('Accounts')], ['entries', __('Credit and debit')], ['exchange', __('Exchange')], ['hawala', __('Hawala')], ['expenses', __('Expenses')], ['phone', __('Phone')], ['users', __('Users')]] as [$a, $l])
                <a href="#{{ $a }}" class="inline-flex items-center h-11 px-4 rounded-full bg-white text-[14.5px] font-bold text-ink hover:text-brand shrink-0">{{ $l }}</a>
            @endforeach
        </div>
    </nav>

    <x-site.part id="accounts" :eyebrow="__('Accounts')" :title="__('Customers, sarafs and banks, with the balance of each currency in its own column.')" shot="accounts"
                 :text="__('Find any account by name, number or phone. Green means you owe the account, red means the account owes you.')"
                 :points="[__('Any number of accounts and currencies'), __('A WhatsApp number with the country code for each customer'), __('An account with history is closed, never lost')]" />
    <x-site.part flip tone="#e4f6ee" :eyebrow="__('Account statement')" :title="__('A statement that reads like a bank statement.')" shot="statement"
                 :text="__('All currencies together with a running balance for each, or one currency alone. Credit, debit, transfer and exchange for the account without leaving the page. PDF, Excel and print.')" />

    <x-site.part id="entries" tone="#fff3d6" :eyebrow="__('Credit and debit')" :title="__('An entry takes a few seconds.')" shot="entry"
                 :text="__('Pick the account, type the amount, choose the currency. Through the cash or not. You see the balance before and after, before you save.')"
                 :points="[__('Several entries at once on one page'), __('A printed slip for any entry'), __('A WhatsApp message to the customer with the new balance')]" />
    <x-site.part flip tone="#e4f6ee" :eyebrow="__('Journal')" :title="__('The journal: everything that was entered, and by whom.')" shot="journal"
                 :text="__('Today, yesterday and the difference at the top. Search and filter by account, currency, kind and dates; the Excel and PDF follow the same filters.')" />

    <x-site.part id="exchange" tone="#ffe3ea" :eyebrow="__('Exchange')" :title="__('Type the rate the way you say it. The profit is counted for you.')" shot="exchange"
                 :text="__('Buy and sell any pair of currencies, for the cash or for a customer\'s account. Every exchange shows its profit in dollars.')"
                 :points="[__('Today\'s rates one tap away from every page'), __('Rates shown as 1 USD = 66.8 AFN'), __('Exchange inside a customer\'s account')]" />

    <x-site.part id="hawala" flip :eyebrow="__('Hawala')" :title="__('Outgoing, incoming and unpaid hawalas, each with its commission.')" shot="hawala"
                 :text="__('An outgoing hawala is recorded at once. An incoming hawala waits in the unpaid list until you pay it. Filter by dates, currency and saraf.')"
                 :points="[__('Sender, receiver and phone on every hawala'), __('Totals for each currency at the top'), __('A commission report by currency and saraf')]" />

    <x-site.part id="expenses" tone="#fff3d6" :eyebrow="__('Expenses')" :title="__('Know where the money of the office goes.')" shot="expenses"
                 :text="__('Rent, salaries, electricity or your own types, in any currency. The month is added up in dollars and shown by type.')" />

    <section id="phone" class="site-wrap scroll-mt-36 py-3">
        <div class="relative overflow-hidden rounded-[28px] bg-[#101a33] text-white grid md:grid-cols-2 gap-10 items-end px-6 sm:px-12 pt-10 sm:pt-12">
            <div class="pointer-events-none absolute -end-10 -top-16 w-56 h-56 rounded-full bg-[#2f5bea]/40" aria-hidden="true"></div>
            <div class="relative pb-10 sm:pb-12 self-center">
                <p class="site-eyebrow" style="background: #ffc43d; color: #101a33">{{ __('Phone') }}</p>
                <h2 class="site-h2 !text-white">{{ __('The whole system on a phone.') }}</h2>
                <p class="mt-4 text-[17px] leading-[1.9] font-medium text-white/85 max-w-[480px]">{{ __('Add it to the home screen and it opens like an app on Android and iPhone. After the first visit each page needs only a few kilobytes, so it works on weak internet.') }}</p>
            </div>
            <x-site.shot name="phone" phone :alt="__('SarafBook on a phone')" class="relative [&_img]:rounded-b-none [&_img]:border-b-0 [&_img]:shadow-none max-h-[420px] overflow-hidden" />
        </div>
    </section>

    <x-site.part id="users" tone="#e4f6ee" :eyebrow="__('Users and permissions')" :title="__('Each user sees only what they may.')" shot="roles"
                 :text="__('Owner, manager, cashier and viewer are ready, and you can make your own roles. Every sign-in and every change is written in the audit log with the user and the time.')"
                 :points="[__('Reports of deleted and of edited entries'), __('A notification when a colleague changes an entry'), __('Your logo, phones and address on slips and reports')]" />

    <x-site.cta />
</x-site-layout>
