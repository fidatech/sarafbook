<x-site-layout :title="__('Reports')">
    <x-site.head :eyebrow="__('Reports')" :title="__('The figures a sarafi wants every evening.')"
                 :text="__('Every report opens on the screen, prints cleanly and goes to PDF and Excel. Green is credit and red is debit, everywhere.')" />

    <div class="max-w-[1200px] mx-auto px-5 lg:px-8 pb-20">
        <x-site.shot name="reports" eager :alt="__('Reports')" :caption="__('The reports page: each card shows today\'s figure before you open it.')" />
    </div>

    <x-site.part tint :eyebrow="__('Balance sheet')" :title="__('One final figure in dollars, positive or negative.')" shot="balance"
                 :text="__('The balance of the accounts, the unpaid hawalas and the cash in the till, one column for each currency. Change a rate on the page and see the result at once.')" />

    <x-site.part :eyebrow="__('Final balances in dollars')" :title="__('What each account owes or is owed, all currencies together.')" shot="usd"
                 :text="__('An account can be in credit in one currency and in debit in another. This report values them all in dollars and puts the largest at the top.')" />

    <x-site.part tint :eyebrow="__('Account movements')" :title="__('Who was credited and debited between two dates.')" shot="movement"
                 :text="__('Pick the dates and see the credit, the debit and the difference of every account, grouped by account and by currency.')" />

    <section class="border-t border-line">
        <div class="site-wrap py-16 lg:py-24">
            <h2 class="site-h2">{{ __('All the reports') }}</h2>
            <div class="mt-8 overflow-x-auto bg-white border border-line rounded-[14px]">
                <table class="w-full min-w-[520px] text-[15px]">
                    <thead><tr class="text-start text-muted bg-chip"><th class="px-5 py-3.5 font-bold text-start">{{ __('Report') }}</th><th class="px-5 py-3.5 font-bold text-start">{{ __('What it shows') }}</th></tr></thead>
                    <tbody>
                        @foreach ([
                            [__('Balance sheet'), __('The final balance in dollars, positive or negative')],
                            [__('Cash'), __('The cash in the till for each currency, and its value in dollars')],
                            [__('Debtors and creditors'), __('Each currency in its own column, the largest at the top')],
                            [__('Final balances in dollars'), __('One dollar balance for every account')],
                            [__('Account movements'), __('Credit and debit of each account between two dates')],
                            [__('Profit and loss'), __('Exchange profit and hawala commissions, less expenses, for any period')],
                            [__('Commissions'), __('Hawala commissions by currency and saraf')],
                            [__('Closing balances'), __('The balance of a currency saved at a moment you choose')],
                            [__('Deleted and edited entries'), __('Who changed what and when, with the figures before and after')],
                            [__('Account statement'), __('Every line of an account with a running balance')],
                        ] as [$r, $w])
                            <tr class="border-t border-divider"><td class="px-5 py-3.5 font-bold whitespace-nowrap">{{ $r }}</td><td class="px-5 py-3.5 text-muted">{{ $w }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <x-site.cta />
</x-site-layout>
