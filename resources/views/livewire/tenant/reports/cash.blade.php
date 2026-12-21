<div class="space-y-3">
    <div class="flex flex-wrap items-center gap-2">
        <x-date-input model="date" live class="w-auto" />
        <x-export-menu :pdf="route('export.cash', ['format' => 'pdf', 'date' => $day])" :excel="route('export.cash', ['format' => 'xlsx', 'date' => $day])" />
    </div>
    <div class="rounded-[22px] bg-brand text-white p-5">
        <div class="text-[13px] text-white/75 font-semibold">{{ __('All cash, valued in USD') }}</div>
        <div class="num font-extrabold text-[28px]">{{ money($totalUsd) }} <span class="text-accent text-[15px]">USD</span></div>
        <div class="text-[12px] text-white/70">{{ __('At the rates in Settings.') }}</div>
    </div>
    <div class="card overflow-x-auto">
        <table class="t min-w-[560px]">
            <thead><tr>
                <th>{{ __('Currency') }}</th>
                <th class="text-end!">{{ __('In the till') }}</th>
                <th class="text-end!">{{ __('In on :d', ['d' => cal_date($day)]) }} ↑</th>
                <th class="text-end!">{{ __('Out on :d', ['d' => cal_date($day)]) }} ↓</th>
                <th class="text-end!">USD</th>
            </tr></thead>
            <tbody>
            @foreach ($rows as $r)
                <tr>
                    <td><span class="font-bold">{{ $r['currency']->name() }}</span> <span class="text-muted num text-[12px]">{{ $r['currency']->code }}</span></td>
                    <td class="text-end num font-extrabold">{{ money($r['balance']) }}</td>
                    <td class="text-end num text-credit">{{ bccomp($r['in'], '0', 4) ? money($r['in']) : '' }}</td>
                    <td class="text-end num text-debit">{{ bccomp($r['out'], '0', 4) ? money($r['out']) : '' }}</td>
                    <td class="text-end num text-muted">{{ money($r['usd']) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <a href="{{ route('accounts.show', \App\Models\Account::system(\App\Models\Account::CASH)) }}" wire:navigate class="inline-flex text-[13.5px] font-bold text-brand">{{ __('Open the cash statement') }}</a>
</div>
