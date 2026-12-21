@php
$row = function ($t) {
    $s = $t->subscription; $phone = $t->owner_phone ?? $t->phone;
    return compact('s', 'phone');
};
@endphp
<div class="space-y-5">
    <section class="card">
        <div class="px-5 py-3.5 border-b border-divider"><div class="font-extrabold">{{ __('Renewals in the coming 12 months') }}</div><div class="text-[12.5px] text-muted">{{ __('Paid subscriptions ending each month, at their plan price') }}</div></div>
        <div class="grid grid-cols-3 sm:grid-cols-4 lg:grid-cols-6 xl:grid-cols-12">
            @foreach ($year as $m)
                <div class="p-3 border-b border-e border-divider text-center">
                    <div class="text-[12px] text-muted font-semibold">{{ $m['month']->format('M Y') }}</div>
                    <div class="num font-extrabold text-[18px] mt-1">{{ $m['count'] }}</div>
                    <div class="num text-[12px] text-credit font-bold">{{ $m['amount'] ? '$'.money($m['amount'], 0) : '—' }}</div>
                </div>
            @endforeach
        </div>
    </section>

    @foreach ([[__('Ending soon'), $coming, 'accent'], [__('Already ended'), $expired, 'debit']] as [$heading, $list, $tone])
        <section class="card">
            <div class="flex items-center justify-between gap-2 px-5 py-3.5 border-b border-divider flex-wrap">
                <div class="font-extrabold">{{ $heading }} <span class="num text-muted">({{ $list->count() }})</span></div>
                @if ($loop->first)
                    <select wire:model.live="days" class="select h-9 w-auto text-[13px]">@foreach ([15, 30, 60, 90, 180] as $d)<option value="{{ $d }}">{{ __('next :n days', ['n' => $d]) }}</option>@endforeach</select>
                @endif
            </div>
            <div class="overflow-x-auto"><table class="t">
                <thead><tr><th>{{ __('Client') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Until') }}</th><th>{{ __('Days') }}</th><th>{{ __('Unpaid invoice') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($list as $t)
                    @php ['s' => $s, 'phone' => $phone] = $row($t); $days = (int) now()->startOfDay()->diffInDays($s->until()->copy()->startOfDay(), false); @endphp
                    <tr>
                        <td><a href="{{ route('admin.clients.show', ['tenant' => $t, 'tab' => 'billing']) }}" wire:navigate class="font-bold hover:text-brand">{{ $t->name }}</a><span class="block text-[12px] text-muted">{{ $t->owner_name }}</span></td>
                        <td>{{ $s->plan?->name ?? __('sub.'.$s->status) }}</td>
                        <td class="num font-semibold" dir="ltr">{{ $s->until()->format('Y-m-d') }}</td>
                        <td class="num font-bold {{ $days < 0 ? 'text-debit' : ($days <= $warn ? 'text-accent-ink' : '') }}">{{ $days }}</td>
                        <td>{{ $t->invoices->first()?->number ?? '—' }}</td>
                        <td class="text-end">@if ($phone)<a href="https://wa.me/{{ preg_replace('/\D+/', '', $phone) }}" target="_blank" rel="noopener" class="btn-soft btn-sm">{!! icon('whatsapp', 'w-4 h-4') !!}</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-8">{{ __('Nothing here.') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </section>
    @endforeach
</div>
