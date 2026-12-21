@php $methods = \App\Models\Central\Payment::METHODS; $max = max(1, $months->max('total')); @endphp
<div class="space-y-5">
    <x-slot:actions>
        <select wire:model.live="year" class="select h-10 w-auto">@foreach ($years as $yy)<option value="{{ $yy }}">{{ $yy }}</option>@endforeach</select>
        <button type="button" data-print class="btn-ghost btn-sm h-10">{!! icon('print', 'w-4 h-4') !!} {{ __('Print') }}</button>
    </x-slot:actions>
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
        <x-admin.stat :label="__('Received in :y', ['y' => $y])" :value="'$'.money($total, 0)" icon="cash" tone="credit" />
        <x-admin.stat :label="__('Resellers earned')" :value="'$'.money($commission, 0)" icon="users" tone="accent" />
        <x-admin.stat :label="__('Paid to resellers')" :value="'$'.money($paidOut, 0)" icon="send" tone="debit" />
        <x-admin.stat :label="__('Ours after commission')" :value="'$'.money($total - $commission, 0)" icon="trend" />
    </div>
    <section class="card">
        <div class="px-5 py-3.5 border-b border-divider font-extrabold">{{ __('Month by month') }}</div>
        <div class="overflow-x-auto"><table class="t">
            <thead><tr><th>{{ __('Month') }}</th><th>{{ __('Payments') }}</th><th>{{ __('Received') }}</th><th>{{ __('Commission') }}</th><th>{{ __('Ours') }}</th><th class="w-[40%]"></th></tr></thead>
            <tbody>
            @foreach ($months as $m)
                <tr>
                    <td class="font-semibold">{{ $m['label'] }}</td><td class="num">{{ $m['n'] ?: '—' }}</td>
                    <td class="num font-bold text-credit">{{ $m['total'] ? '$'.money($m['total']) : '—' }}</td>
                    <td class="num">{{ $m['commission'] ? '$'.money($m['commission']) : '—' }}</td>
                    <td class="num font-bold">{{ $m['total'] ? '$'.money($m['total'] - $m['commission']) : '—' }}</td>
                    <td><div class="h-2.5 rounded-full bg-track overflow-hidden"><div class="h-full bg-brand rounded-full" style="width: {{ round($m['total'] / $max * 100) }}%"></div></div></td>
                </tr>
            @endforeach
            </tbody>
            <tfoot><tr><td>{{ __('Total') }}</td><td class="num">{{ $months->sum('n') }}</td><td class="num">${{ money($total) }}</td><td class="num">${{ money($commission) }}</td><td class="num">${{ money($total - $commission) }}</td><td></td></tr></tfoot>
        </table></div>
    </section>
    <div class="grid lg:grid-cols-2 xl:grid-cols-4 gap-4 items-start">
        @foreach ([[__('By method'), $byMethod, fn ($r) => __($methods[$r->method] ?? $r->method)], [__('By plan'), $byPlan, fn ($r) => $r->name ?? __('Without invoice')], [__('By reseller'), $bySeller, fn ($r) => $r->name ?? __('Sold by us')], [__('Top clients'), $topClients, fn ($r) => $r->name]] as [$h, $list, $label])
            <section class="card">
                <div class="px-4 py-3 border-b border-divider font-extrabold">{{ $h }}</div>
                @forelse ($list as $r)
                    <div class="flex items-center justify-between gap-2 px-4 py-2.5 border-b border-divider last:border-b-0 text-[13.5px]"><span class="truncate">{{ $label($r) }}</span><span class="num font-bold">${{ money($r->total, 0) }}</span></div>
                @empty
                    <div class="px-4 py-6 text-center text-muted text-[13px]">—</div>
                @endforelse
            </section>
        @endforeach
    </div>
</div>
