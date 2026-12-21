<div class="space-y-3 lg:space-y-4">
    <section class="card p-3 print:hidden" aria-label="{{ __('Filters') }}">
        <div class="grid grid-cols-2 lg:grid-cols-[290px_150px_minmax(0,1fr)] gap-2.5 items-end">
            <div class="col-span-2 lg:col-span-1"><span class="field-label">{{ __('Dates') }}</span><x-date-range from="from" to="to" /></div>
            <label><span class="field-label">{{ __('Currency') }}</span>
                <select wire:model.live="currency" class="select num"><option value="">{{ __('All') }}</option>@foreach ($currencies as $c)<option value="{{ $c->id }}">{{ $c->code }}</option>@endforeach</select></label>
            <div class="flex justify-end"><x-export-menu :pdf="route('export.closing-balances', ['format' => 'pdf'] + $query)" :excel="route('export.closing-balances', ['format' => 'xlsx'] + $query)" /></div>
        </div>
    </section>

    <section class="card overflow-hidden" wire:loading.class="opacity-60">
        <div class="card-header py-3!"><div><h2 class="card-title">{{ __('Closing balances') }} <span class="num text-muted text-[13px] font-semibold">({{ number_format($rows->total()) }})</span></h2>
            <p class="card-subtitle">{{ __('Saved from the dashboard: double-click a currency card there to keep its balance of that moment.') }}</p></div></div>
        @if ($rows->isEmpty())
            <div class="px-4 py-14 text-center">
                <div class="text-muted text-[14px]">{{ __('No closing balance has been saved yet.') }}</div>
                <a href="{{ route('dashboard') }}" wire:navigate class="btn-ghost btn-sm mt-3">{{ __('Dashboard') }}</a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="t min-w-[640px]">
                    <thead><tr>
                        <th>{{ __('Date') }}</th><th>{{ __('Currency') }}</th><th class="text-end text-credit!">{{ __('Credit') }} ↑</th><th class="text-end text-debit!">{{ __('Debit') }} ↓</th>
                        <th class="text-end">{{ __('Closing balance') }}</th><th class="text-end">{{ __('Cash in the till') }}</th><th>{{ __('User') }}</th>@if ($canDelete)<th class="w-10 print:hidden"></th>@endif
                    </tr></thead>
                    <tbody>
                        @foreach ($rows as $r)
                            @php $sign = bccomp((string) $r->balance, '0', 4); @endphp
                            <tr wire:key="cb-{{ $r->id }}" class="hover:bg-[#F8FAFB]">
                                <td class="num whitespace-nowrap" dir="ltr">{{ $r->closed_at->cal() }} <span class="text-muted text-[12px]">{{ $r->closed_at->format('H:i') }}</span></td>
                                <td class="num font-bold">{{ $r->currency?->code }} <span class="font-normal text-muted text-[12px]">{{ $r->currency?->name() }}</span></td>
                                <td class="text-end num font-bold text-credit">{{ money($r->credit) }}</td>
                                <td class="text-end num font-bold text-debit">{{ money($r->debit) }}</td>
                                <td class="text-end whitespace-nowrap"><x-amount :value="$r->balance" class="text-[14.5px] font-extrabold!" />
                                    <span class="block text-[11px] font-bold {{ $sign > 0 ? 'text-credit' : ($sign < 0 ? 'text-debit' : 'text-muted') }}">{{ $sign > 0 ? __('Credit') : ($sign < 0 ? __('Debit') : '—') }}</span></td>
                                <td class="text-end num">{{ money($r->cash) }}</td>
                                <td class="text-muted text-[12.5px] whitespace-nowrap">{{ $r->user?->name }}</td>
                                @if ($canDelete)
                                    <td class="print:hidden"><button type="button" wire:click="remove({{ $r->id }})" wire:confirm="{{ __('Delete this closing balance?') }}" class="act-btn -my-1.5 act-del" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}">{!! icon('trash', 'w-4 h-4') !!}</button></td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
    <div class="flex justify-end print:hidden">{{ $rows->onEachSide(1)->links('components.pager') }}</div>
</div>
