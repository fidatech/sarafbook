<div class="space-y-3 lg:space-y-4">
    <section class="card p-3 print:hidden" aria-label="{{ __('Filters') }}">
        <div class="grid grid-cols-2 lg:grid-cols-[290px_150px_170px_minmax(0,1fr)_auto] gap-2.5 items-end">
            <div class="col-span-2 lg:col-span-1"><span class="field-label">{{ __('Dates') }}</span><x-date-range from="from" to="to" /></div>
            <label><span class="field-label">{{ __('Currency') }}</span>
                <select wire:model.live="currency" class="select num"><option value="">{{ __('All') }}</option>@foreach ($currencies as $c)<option value="{{ $c->id }}">{{ $c->code }}</option>@endforeach</select></label>
            <label><span class="field-label">{{ __('Hawala') }}</span>
                <select wire:model.live="direction" class="select"><option value="">{{ __('All') }}</option><option value="out">{{ __('Outgoing') }}</option><option value="in">{{ __('Incoming') }}</option></select></label>
            <label class="col-span-2 lg:col-span-1"><span class="field-label">{{ __('Saraf') }}</span>
                <select wire:model.live="saraf" class="select"><option value="">{{ __('All') }}</option>@foreach ($sarafList as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label>
            <span class="col-span-2 lg:col-span-1 flex justify-end"><x-export-menu :pdf="route('export.commissions', ['format' => 'pdf'] + $query)" :excel="route('export.commissions', ['format' => 'xlsx'] + $query)" /></span>
        </div>
    </section>

    {{-- what was earned: one card per currency, and everything in dollars --}}
    <section class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-2.5 lg:gap-3" wire:loading.class="opacity-60">
        <div class="card p-3.5 bg-brand! text-white">
            <div class="text-[12px] opacity-80">{{ __('All commission in dollars') }}</div>
            <div class="num font-extrabold text-[22px] mt-1" dir="ltr">{{ money($usd, 2) }} <span class="text-[13px] opacity-80">USD</span></div>
            <div class="text-[11.5px] opacity-80 mt-1">{{ trans_choice(':count hawala|:count hawalas', $count, ['count' => $count]) }}</div>
        </div>
        @foreach ($totals as $t)
            <div class="card p-3.5">
                <div class="flex items-center justify-between"><span class="num font-extrabold text-[13px] text-brand">{{ $t['currency']->code }}</span><span class="text-[11px] text-muted num">{{ $t['n'] }}</span></div>
                <div class="num font-extrabold text-[20px] text-credit mt-1" dir="ltr">{{ money($t['commission']) }}</div>
                <div class="text-[11.5px] text-muted mt-1">{{ __('On hawalas of') }} <span class="num" dir="ltr">{{ money($t['amount'], 0) }}</span></div>
            </div>
        @endforeach
    </section>

    @if ($sarafs->isNotEmpty())
        <section class="card overflow-hidden" wire:loading.class="opacity-60">
            <div class="card-header py-3!"><h2 class="card-title">{{ __('Commission by saraf') }}</h2></div>
            <div class="overflow-x-auto">
                <table class="t">
                    <thead><tr><th>{{ __('Saraf') }}</th><th class="text-end">{{ __('Hawalas') }}</th>@foreach ($totals as $t)<th class="text-end num">{{ $t['currency']->code }}</th>@endforeach<th class="text-end">USD ≈</th></tr></thead>
                    <tbody>
                        @foreach ($sarafs as $s)
                            <tr class="hover:bg-[#F8FAFB]">
                                <td><a href="{{ route('accounts.show', $s['id']) }}" wire:navigate class="font-bold hover:text-brand">{{ $s['name'] }}</a></td>
                                <td class="text-end num text-muted">{{ $s['n'] }}</td>
                                @foreach ($totals as $t)<td class="text-end num font-bold text-credit">{{ isset($s['per'][$t['currency']->code]) ? money($s['per'][$t['currency']->code]) : '-' }}</td>@endforeach
                                <td class="text-end num font-extrabold">{{ money($s['usd'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <section class="card overflow-hidden" wire:loading.class="opacity-60">
        <div class="card-header py-3!"><h2 class="card-title">{{ __('Commissions') }} <span class="num text-muted text-[13px] font-semibold">({{ number_format($rows->total()) }})</span></h2></div>
        @if ($rows->isEmpty())
            <div class="px-4 py-14 text-center text-muted text-[14px]">{{ __('No commission was earned in this period.') }}</div>
        @else
            <div class="overflow-x-auto">
                <table class="t min-w-[720px]">
                    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Hawala') }}</th><th>{{ __('Saraf') }}</th><th>{{ __('Sender') }} → {{ __('Receiver') }}</th><th class="text-end">{{ __('Amount') }}</th><th class="text-end text-credit!">{{ __('Commission') }}</th><th>{{ __('User') }}</th></tr></thead>
                    <tbody>
                        @foreach ($rows as $h)
                            <tr wire:key="cm-{{ $h->id }}" class="hover:bg-[#F8FAFB]">
                                <td class="num whitespace-nowrap" dir="ltr">{{ ($h->paid_at ?? $h->posted_at)->cal() }}</td>
                                <td class="whitespace-nowrap"><span class="chip {{ $h->direction === 'out' ? 'bg-debit-soft text-debit-ink' : 'bg-credit-soft text-credit-ink' }}">{{ $h->direction === 'out' ? __('Outgoing') : __('Incoming') }}</span> <span class="num text-muted">{{ $h->number }}</span></td>
                                <td class="font-bold">{{ $h->partner?->name }}</td>
                                <td class="text-[13px]">{{ $h->sender_name ?: '—' }} → {{ $h->receiver_name ?: '—' }}</td>
                                <td class="text-end num whitespace-nowrap" dir="ltr">{{ money($h->amount) }} {{ $h->currency?->code }}</td>
                                <td class="text-end num font-extrabold text-credit whitespace-nowrap" dir="ltr">{{ money($h->commission) }} {{ $h->currency?->code }}</td>
                                <td class="text-muted text-[13px]">{{ $h->creator?->name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
    <div class="flex justify-end print:hidden">{{ $rows->onEachSide(1)->links('components.pager') }}</div>
</div>
