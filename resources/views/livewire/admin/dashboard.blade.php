<div class="space-y-5">
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 lg:gap-4">
        <x-admin.stat :label="__('Clients')" :value="number_format($total)" icon="building" :href="route('admin.tenants')"
            :foot="'<span class=\'text-credit font-bold\'>'.number_format($states['active'] ?? 0).'</span> '.e(__('active')).' · '.number_format($states['trial'] ?? 0).' '.e(__('on trial')).' · +'.number_format($newThisMonth).' '.e(__('this month'))" />
        @if ($billing)
            <x-admin.stat :label="__('Received this month')" :value="'$'.money($thisMonth, 0)" icon="cash" tone="credit" :href="route('admin.payments')"
                :foot="e(__('This year')).': <b class=\'num\'>$'.money($thisYear, 0).'</b>'" />
            <x-admin.stat :label="__('Still to be paid')" :value="'$'.money($unpaid->total, 0)" icon="file" tone="accent" :href="route('admin.invoices', ['status' => 'unpaid'])"
                :foot="number_format($unpaid->n).' '.e(__('unpaid invoices'))" />
        @endif
        <x-admin.stat :label="__('Need attention')" :value="number_format(($states['ends_soon'] ?? 0) + ($states['expired'] ?? 0) + ($states['suspended'] ?? 0))" icon="clock" tone="debit" :href="route('admin.renewals')"
            :foot="number_format($states['ends_soon'] ?? 0).' '.e(__('end soon')).' · '.number_format($states['expired'] ?? 0).' '.e(__('expired'))" />
    </div>

    <div class="grid xl:grid-cols-3 gap-4 lg:gap-5">
        @if ($billing)
            <section class="card xl:col-span-2">
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-divider">
                    <div><div class="font-extrabold">{{ __('Money received, month by month') }}</div><div class="text-[12.5px] text-muted">{{ __('US dollars') }} · {{ __('last 12 months') }}</div></div>
                    <a href="{{ route('admin.income') }}" wire:navigate class="text-[13px] font-bold text-brand">{{ __('Income report') }}</a>
                </div>
                @php $max = max(1, $chart->max('value')); @endphp
                <div class="px-5 pt-6 pb-4">
                    <div class="flex items-end gap-1.5 sm:gap-2.5 h-[190px]" dir="ltr">
                        @foreach ($chart as $m)
                            <div class="flex-1 h-full flex flex-col justify-end items-center gap-1.5 group" title="{{ $m['label'] }} {{ $m['year'] }}: ${{ money($m['value'], 0) }}">
                                <span class="text-[10.5px] font-bold num text-muted opacity-0 group-hover:opacity-100">{{ $m['value'] ? '$'.money($m['value'], 0) : '' }}</span>
                                <div class="w-full max-w-[34px] rounded-t-[6px] {{ $loop->last ? 'bg-accent' : 'bg-brand' }}" style="height: {{ max(2, round($m['value'] / $max * 100)) }}%"></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex gap-1.5 sm:gap-2.5 mt-2 border-t border-divider pt-2" dir="ltr">
                        @foreach ($chart as $m)<div class="flex-1 text-center text-[11px] text-muted">{{ $m['label'] }}</div>@endforeach
                    </div>
                </div>
            </section>
        @endif

        <section class="card">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-divider">
                <div class="font-extrabold">{{ __('Clients to look at') }}</div>
                <a href="{{ route('admin.renewals') }}" wire:navigate class="text-[13px] font-bold text-brand">{{ __('All') }}</a>
            </div>
            @forelse ($attention as $t)
                <a href="{{ route('admin.clients.show', $t) }}" wire:navigate class="row-link">
                    <span class="flex-1 min-w-0"><span class="block font-bold text-[14px] truncate">{{ $t->name }}</span>
                        <span class="block text-[12px] text-muted num" dir="ltr">{{ $t->subscription?->until()?->format('Y-m-d') ?? '—' }}</span></span>
                    <x-admin.state :state="$t->state()" />
                </a>
            @empty
                <p class="px-5 py-8 text-center text-muted text-[13.5px]">{{ __('Every subscription is in order.') }}</p>
            @endforelse
        </section>

        @if ($billing)
            <section class="card">
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-divider">
                    <div class="font-extrabold">{{ __('Last payments') }}</div>
                    <a href="{{ route('admin.payments') }}" wire:navigate class="text-[13px] font-bold text-brand">{{ __('All') }}</a>
                </div>
                @forelse ($lastPayments as $p)
                    <div class="row-link">
                        <x-tone-icon icon="cash" tone="credit" size="w-9 h-9" />
                        <span class="flex-1 min-w-0"><span class="block font-bold text-[14px] truncate">{{ $p->tenant?->name }}</span><span class="block text-[12px] text-muted num" dir="ltr">{{ $p->paid_on->format('Y-m-d') }} · {{ $p->number }}</span></span>
                        <span class="num font-extrabold text-credit">${{ money($p->amount, 0) }}</span>
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-muted text-[13.5px]">{{ __('Nothing here yet') }}</p>
                @endforelse
            </section>
        @endif

        @if ($tickets !== null)
            <section class="card">
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-divider">
                    <div class="font-extrabold">{{ __('Tickets waiting for us') }}</div>
                    <a href="{{ route('admin.tickets') }}" wire:navigate class="text-[13px] font-bold text-brand">{{ __('All') }}</a>
                </div>
                @forelse ($tickets as $t)
                    <a href="{{ route('admin.tickets.show', $t) }}" wire:navigate class="row-link">
                        <span class="flex-1 min-w-0"><span class="block font-bold text-[14px] truncate">{{ $t->subject }}</span><span class="block text-[12px] text-muted truncate">{{ $t->tenant?->name }} · {{ $t->last_message_at?->diffForHumans() }}</span></span>
                        @if ($t->priority === 'urgent')<span class="chip bg-debit-soft text-debit-ink">{{ __('Urgent') }}</span>@endif
                    </a>
                @empty
                    <p class="px-5 py-8 text-center text-muted text-[13.5px]">{{ __('No ticket is waiting.') }}</p>
                @endforelse
            </section>
        @endif

        <section class="card">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-divider">
                <div class="font-extrabold">{{ __('New sign-ups') }}</div>
                <a href="{{ route('admin.signups') }}" wire:navigate class="text-[13px] font-bold text-brand">{{ __('All') }}</a>
            </div>
            @forelse ($signups as $t)
                <a href="{{ route('admin.clients.show', $t) }}" wire:navigate class="row-link">
                    <x-tone-icon icon="plus" tone="accent" size="w-9 h-9" />
                    <span class="flex-1 min-w-0"><span class="block font-bold text-[14px] truncate">{{ $t->name }}</span><span class="block text-[12px] text-muted truncate">{{ $t->owner_name }} · <span dir="ltr">{{ $t->owner_phone }}</span></span></span>
                    <span class="text-[12px] text-muted">{{ $t->created_at?->diffForHumans() }}</span>
                </a>
            @empty
                <p class="px-5 py-8 text-center text-muted text-[13.5px]">{{ __('No new sign-up.') }}</p>
            @endforelse
            @if ($claims)
                <a href="{{ route('admin.sellers') }}" wire:navigate class="flex items-center gap-2 px-5 py-3 border-t border-divider text-[13px] font-bold text-accent-ink bg-accent-soft rounded-b-[14px]">{!! icon('users', 'w-4 h-4') !!} {{ __(':n payments reported by resellers wait for you', ['n' => $claims]) }}</a>
            @endif
        </section>
    </div>
</div>
