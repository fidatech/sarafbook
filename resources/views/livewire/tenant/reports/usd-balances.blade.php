<div class="space-y-3 lg:space-y-4">
    {{-- totals --}}
    <section class="grid grid-cols-1 sm:grid-cols-3 gap-3 print:hidden" wire:loading.class="opacity-60">
        <button type="button" wire:click="$set('side', '{{ $side === 'credit' ? '' : 'credit' }}')" class="card p-4 text-start border-s-4 border-s-credit {{ $side === 'credit' ? 'ring-2 ring-credit/40' : '' }}">
            <span class="block text-[12.5px] font-semibold text-muted">{{ __('Accounts in credit (we owe them)') }}</span>
            <span class="block num font-extrabold text-[24px] text-credit mt-0.5">${{ money($credit, 0) }}</span>
            <span class="block text-[12px] text-muted">{{ trans_choice(':count account|:count accounts', $creditors, ['count' => $creditors]) }}</span>
        </button>
        <button type="button" wire:click="$set('side', '{{ $side === 'debit' ? '' : 'debit' }}')" class="card p-4 text-start border-s-4 border-s-debit {{ $side === 'debit' ? 'ring-2 ring-debit/40' : '' }}">
            <span class="block text-[12.5px] font-semibold text-muted">{{ __('Accounts in debit (they owe us)') }}</span>
            <span class="block num font-extrabold text-[24px] text-debit mt-0.5">${{ money($debit, 0) }}</span>
            <span class="block text-[12px] text-muted">{{ trans_choice(':count account|:count accounts', $debtors, ['count' => $debtors]) }}</span>
        </button>
        <div class="card p-4">
            <span class="block text-[12.5px] font-semibold text-muted">{{ __('Difference') }}</span>
            <span class="block mt-0.5"><x-amount :value="$net" :decimals="0" class="text-[24px] font-extrabold!" /> <span class="text-[12px] font-bold text-muted">USD</span></span>
            <span class="block text-[12px] text-muted">{{ __('Every balance valued at today\'s rate.') }}</span>
        </div>
    </section>

    <section class="card overflow-hidden">
        <div class="flex flex-wrap items-center gap-2 p-3 border-b border-divider print:hidden">
            <label class="relative flex-1 min-w-[200px]">
                <span class="absolute inset-y-0 start-3 flex items-center text-muted">{!! icon('search', 'w-4 h-4') !!}</span>
                <input type="search" wire:model.live.debounce.300ms="q" class="input ps-9 h-10" placeholder="{{ __('Name, number or phone') }}" aria-label="{{ __('Search') }}">
            </label>
            <select wire:model.live="type" class="select h-10 w-auto" aria-label="{{ __('Account type') }}"><option value="">{{ __('All types') }}</option>@foreach (['customer', 'saraf', 'bank'] as $t)<option value="{{ $t }}">{{ __('account.'.$t) }}</option>@endforeach</select>
            <select wire:model.live="side" class="select h-10 w-auto" aria-label="{{ __('Balance') }}"><option value="">{{ __('Credit and debit') }}</option><option value="credit">{{ __('Credit') }}</option><option value="debit">{{ __('Debit') }}</option></select>
            <select wire:model.live="sort" class="select h-10 w-auto" aria-label="{{ __('Order') }}"><option value="amount">{{ __('Biggest balance first') }}</option><option value="credit">{{ __('Biggest credit first') }}</option><option value="debit">{{ __('Biggest debit first') }}</option><option value="number">{{ __('By account number') }}</option></select>
            <x-export-menu :pdf="route('export.usd-balances', ['format' => 'pdf'] + $query)" :excel="route('export.usd-balances', ['format' => 'xlsx'] + $query)" />
        </div>
        <div class="hidden print:block px-1 pb-3"><div class="font-extrabold text-[18px]">{{ setting('company_name', tenant('name')) }}</div><div>{{ __('Final balances in dollars') }} · <span class="num">{{ now()->cal() }}</span></div></div>

        @if ($list->isEmpty())
            <div class="px-4 py-14 text-center text-muted text-[14px]">{{ __('No account has a balance.') }}</div>
        @else
            <div class="overflow-x-auto" wire:loading.class="opacity-60">
                <table class="t min-w-[720px]">
                    <thead><tr>
                        <th class="w-10">#</th><th>{{ __('Account') }}</th>
                        @foreach ($codes as $code)<th class="text-end num">{{ $code }}</th>@endforeach
                        <th class="text-end">{{ __('Final balance') }} $</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($list as $a)
                            @php $sign = bccomp($a['net'], '0', 2); $by = collect($a['parts'])->keyBy('code'); @endphp
                            <tr wire:key="ub-{{ $a['id'] }}" class="hover:bg-[#F8FAFB]">
                                <td class="num text-muted">{{ ($list->currentPage() - 1) * $list->perPage() + $loop->iteration }}</td>
                                <td><a href="{{ route('accounts.show', $a['id']) }}" wire:navigate class="font-bold hover:text-brand">{{ $a['name'] }}</a><span class="block text-[11.5px] text-muted">{{ __('account.'.$a['type']) }} · <span class="num">#{{ $a['number'] }}</span></span></td>
                                @foreach ($codes as $code)
                                    {{-- green when the account is in credit in this currency, red when in debit, a dash when it has no balance in it --}}
                                    <td class="text-end">@if (isset($by[$code]))<x-amount :value="$by[$code]['amount']" :decimals="0" />@else<span class="text-muted">-</span>@endif</td>
                                @endforeach
                                <td class="text-end whitespace-nowrap bg-[#FAFCFC]"><x-amount :value="$a['net']" class="text-[14.5px] font-extrabold!" />
                                    <span class="block text-[11px] font-bold {{ $sign > 0 ? 'text-credit' : ($sign < 0 ? 'text-debit' : 'text-muted') }}">{{ $sign > 0 ? __('Credit') : ($sign < 0 ? __('Debit') : '—') }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr>
                        <td colspan="{{ count($codes) + 2 }}">{{ __('Total') }} <span class="font-semibold text-muted text-[12px]">· {{ trans_choice(':count account|:count accounts', $creditors + $debtors, ['count' => $creditors + $debtors]) }} · {{ __('Credit') }} <span class="num text-credit">${{ money($credit, 0) }}</span> · {{ __('Debit') }} <span class="num text-debit">${{ money($debit, 0) }}</span></span></td>
                        <td class="text-end"><x-amount :value="$net" /></td>
                    </tr></tfoot>
                </table>
            </div>
        @endif
    </section>
    <div class="flex justify-end print:hidden">{{ $list->onEachSide(1)->links('components.pager') }}</div>
</div>
