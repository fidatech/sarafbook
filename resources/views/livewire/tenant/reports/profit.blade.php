<div class="space-y-3 max-w-[760px]">
    <div class="flex flex-wrap gap-2 items-end">
        <x-export-menu class="order-last ms-auto" :pdf="route('export.profit', ['format' => 'pdf', 'from' => substr($from, 0, 10), 'to' => substr($to, 0, 10)])" :excel="route('export.profit', ['format' => 'xlsx', 'from' => substr($from, 0, 10), 'to' => substr($to, 0, 10)])" />
        <label><span class="field-label">{{ __('From') }}</span><x-date-input model="from" live class="w-auto" /></label>
        <label><span class="field-label">{{ __('To') }}</span><x-date-input model="to" live class="w-auto" /></label>
        <div class="flex gap-1.5 flex-wrap">
            @foreach (['today' => __('Today'), 'month' => __('This month'), 'last' => __('Last month'), 'year' => __('This year')] as $k => $l)
                <button type="button" wire:click="preset('{{ $k }}')" class="btn-ghost btn-sm">{{ $l }}</button>
            @endforeach
        </div>
    </div>
    <div class="rounded-[22px] {{ bccomp($net, '0', 4) >= 0 ? 'bg-brand' : 'bg-debit' }} text-white p-5">
        <div class="text-[13px] text-white/75 font-semibold">{{ __('Net profit') }} · <span class="num">{{ substr($from, 0, 10) }} → {{ substr($to, 0, 10) }}</span></div>
        <div class="num font-extrabold text-[30px]">{{ bccomp($net, '0', 4) < 0 ? '−' : '' }}{{ money(ltrim($net, '-')) }} <span class="text-accent text-[15px]">USD</span></div>
    </div>
    <div class="card overflow-hidden">
        <div class="flex justify-between px-4 py-3 border-b border-divider">
            <span><span class="font-bold">{{ __('Exchange profit') }}</span> <span class="text-muted text-[12.5px]">· {{ __(':n exchanges', ['n' => $exchangeCount]) }}</span></span>
            <x-amount :value="$exchange" currency="USD" />
        </div>
        <div class="flex justify-between px-4 py-3 border-b border-divider">
            <span class="font-bold">{{ __('Hawala commissions') }}</span>
            <x-amount :value="$commission" currency="USD" />
        </div>
        @if (bccomp($otherIncome, '0', 4))
            <div class="flex justify-between px-4 py-3 border-b border-divider">
                <span class="font-bold">{{ __('Other income') }}</span>
                <x-amount :value="$otherIncome" currency="USD" />
            </div>
        @endif
        <div class="flex justify-between px-4 py-3 border-b border-divider bg-[#F6F9FA]">
            <span class="font-bold">{{ __('Expenses') }}</span>
            <x-amount :value="bcmul($expenses, '-1', 4)" currency="USD" />
        </div>
        @foreach ($expenseBy as $id => $v)
            <div class="flex justify-between px-4 ps-8 py-2 border-b border-divider text-[13.5px] text-muted">
                <span>{{ $expenseAccounts[$id]->name ?? '—' }}</span><span class="num">{{ money($v) }}</span>
            </div>
        @endforeach
    </div>
    <p class="text-[12.5px] text-muted">{{ __('Amounts in other currencies are valued in USD at the rates in Settings. Imported exchanges from the old system are valued at today\'s rates.') }}</p>
</div>
