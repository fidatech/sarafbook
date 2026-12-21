@php
    $n = count($days);
    $every = max(1, (int) ceil($n / 10));                       // about ten date labels under a chart
    $short = fn ($d) => substr($d->cal(), 5);                   // "09-25"
    $maxFlow = max(1, ...array_map(fn ($d) => max($d['cr'], $d['dr']), $days));
    $palette = ['#0E4A5C', '#E8A33D', '#15803D', '#DC2626', '#5B8FA3', '#8A979C', '#7A4D0E'];
    $periods = ['today' => __('Today'), '7' => __('7 days'), '30' => __('30 days'), 'month' => __('This month'), 'last' => __('Last month')];
    $compact = fn (float $v) => abs($v) >= 1e6 ? round($v / 1e6, 1).'M' : (abs($v) >= 1e3 ? round($v / 1e3, 1).'K' : (string) round($v));
@endphp
<div class="space-y-4 lg:space-y-5">
    {{-- Final balance of every currency: green when the balance is credit, red when it is debit --}}
    @if ($positions->isNotEmpty())
        <section aria-label="{{ __('Final balance by currency') }}">
            <div class="flex items-center gap-2.5 mb-2.5">
                <span class="w-1 h-4 rounded-full bg-accent" aria-hidden="true"></span>
                <h2 class="font-extrabold text-[15px]">{{ __('Final balance by currency') }}</h2>
                <span class="text-[12px] text-muted max-sm:hidden">{{ __('Customers, sarafs and banks') }}</span>
                <span class="flex-1 h-px bg-line" aria-hidden="true"></span>
                @if ($canReports)<a href="{{ route('reports.closing-balances') }}" wire:navigate class="text-[11.5px] font-bold text-brand whitespace-nowrap" title="{{ __('Double-click a card to save its closing balance') }}">{{ __('Closing balances') }}</a>@endif
                <span class="flex items-center gap-3 text-[11.5px] font-semibold text-muted">
                    <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-credit"></span>{{ __('Credit') }}</span>
                    <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-debit"></span>{{ __('Debit') }}</span>
                </span>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-2.5 lg:gap-3">
                @foreach ($positions as $p)
                    @php $sign = bccomp($p['net'], '0', 4); $isCr = $sign > 0; $tone = $sign === 0 ? 'muted' : ($isCr ? 'credit' : 'debit'); @endphp
                    {{-- one click opens the report (after a short wait); a double click saves the closing balance of this moment --}}
                    <a href="{{ $canReports ? route($isCr ? 'reports.creditors' : 'reports.debtors', ['c' => $p['currency']->id]) : route('journal') }}"
                       @if ($canReports)
                           x-data="{ t: null, saved: false }" title="{{ __('Double-click to save the closing balance') }}"
                           @click.prevent="clearTimeout(t); t = setTimeout(() => Livewire.navigate($el.href), 320)"
                           @dblclick.prevent="clearTimeout(t); if (!saved) { saved = true; $wire.close({{ $p['currency']->id }}); setTimeout(() => saved = false, 4000) }"
                           :class="saved && 'ring-2 ring-brand'"
                       @else wire:navigate @endif
                       class="relative overflow-hidden rounded-[12px] border p-3 lg:p-3.5 transition hover:-translate-y-0.5 {{ $tone === 'credit' ? 'bg-[#F0F9F3] border-credit/25 hover:border-credit/60' : ($tone === 'debit' ? 'bg-[#FEF2F2] border-debit/25 hover:border-debit/60' : 'bg-white border-line') }}">
                        <span class="absolute inset-y-0 start-0 w-1 {{ $tone === 'credit' ? 'bg-credit' : ($tone === 'debit' ? 'bg-debit' : 'bg-line') }}" aria-hidden="true"></span>
                        <span class="flex items-center justify-between gap-2">
                            <span class="font-extrabold text-[13px] num">{{ $p['currency']->code }} <span class="font-semibold text-muted text-[11.5px]">{{ $p['currency']->name() }}</span></span>
                            <span class="text-[10.5px] font-bold px-1.5 py-0.5 rounded-full text-white {{ $tone === 'credit' ? 'bg-credit' : ($tone === 'debit' ? 'bg-debit' : 'bg-muted') }}">{{ $sign === 0 ? '—' : ($isCr ? __('Credit') : __('Debit')) }}</span>
                        </span>
                        <span class="block num font-extrabold text-[19px] lg:text-[21px] leading-tight mt-1.5 {{ $tone === 'credit' ? 'text-credit' : ($tone === 'debit' ? 'text-debit' : 'text-muted') }}" dir="ltr">{{ money(ltrim($p['net'], '-'), 0) }}</span>
                        <span class="flex justify-between gap-2 mt-1.5 text-[11px] text-muted num">
                            <span><span class="text-credit font-bold">↑</span> {{ money($p['credit'], 0) }}</span>
                            <span><span class="text-debit font-bold">↓</span> {{ money($p['debit'], 0) }}</span>
                        </span>
                        @if ($canReports && isset($lastClosed[$p['currency']->id]))
                            <span class="block mt-1 text-[10.5px] text-muted">{{ __('Closed') }}: <span class="num" dir="ltr">{{ cal_date($lastClosed[$p['currency']->id], true) }}</span></span>
                        @endif
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Filters --}}
    <section class="card p-2.5 flex flex-wrap items-center gap-2.5 print:hidden" aria-label="{{ __('Filters') }}">
        <div class="seg overflow-x-auto max-w-full min-w-0 max-sm:w-full">
            @foreach ($periods as $k => $l)
                <button type="button" wire:click="$set('period', '{{ $k }}')" class="seg-item" aria-pressed="{{ $period === (string) $k ? 'true' : 'false' }}">{{ $l }}</button>
            @endforeach
            <button type="button" wire:click="custom" class="seg-item" aria-pressed="{{ $period === 'custom' ? 'true' : 'false' }}">{{ __('Custom') }}</button>
        </div>
        @if ($period === 'custom')
            <div wire:key="custom-dates" class="w-full sm:w-[290px]"><x-date-range from="from" to="to" /></div>
        @endif
        <div class="flex items-center gap-3 ms-auto max-sm:w-full max-sm:justify-between">
            <span class="text-[12.5px] text-muted num" dir="ltr" wire:loading.class="opacity-40">{{ $periodLabel }}</span>
        </div>
    </section>

    {{-- Where the business stands --}}
    <section class="grid grid-cols-2 xl:grid-cols-4 gap-3 lg:gap-4">
        <a href="{{ $canReports ? route('reports.cash') : '#' }}" wire:navigate class="rounded-[12px] bg-brand text-white p-4 lg:p-5 relative overflow-hidden shadow-[0_8px_20px_-8px_rgba(14,74,92,.6)]">
            <svg class="absolute -top-8 -end-8 w-32 h-32 opacity-[.14]" viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="40" fill="none" stroke="#E8A33D" stroke-width="14"/></svg>
            <div class="text-[12.5px] font-semibold text-white/75">{{ __('Cash in the till') }}</div>
            <div class="num font-extrabold text-[22px] lg:text-[26px] leading-tight mt-1">${{ money($cashUsd, 0) }}</div>
            <div class="text-[12px] text-white/70 mt-1.5">{{ trans_choice(':count currency|:count currencies', $cash->count(), ['count' => $cash->count()]) }} · {{ now()->translatedFormat('l') }} {{ \App\Support\Cal::long(now()) }}</div>
        </a>
        @if ($canReports)
            <a href="{{ route('reports.debtors') }}" wire:navigate class="card p-4 lg:p-5 hover:border-debit/40">
                <div class="flex items-start justify-between gap-2"><div class="text-[12.5px] font-semibold text-muted">{{ __('They owe us') }}</div><x-tone-icon icon="down" tone="debit" size="w-8 h-8" class="max-sm:hidden" /></div>
                <div class="num font-extrabold text-[22px] lg:text-[26px] leading-tight text-debit mt-1">${{ money($owe['debit']['usd'], 0) }}</div>
                <div class="text-[12px] text-muted mt-1.5">{{ trans_choice(':count account|:count accounts', $owe['debit']['n'], ['count' => $owe['debit']['n']]) }}</div>
            </a>
            <a href="{{ route('reports.creditors') }}" wire:navigate class="card p-4 lg:p-5 hover:border-credit/40">
                <div class="flex items-start justify-between gap-2"><div class="text-[12.5px] font-semibold text-muted">{{ __('We owe them') }}</div><x-tone-icon icon="up" tone="credit" size="w-8 h-8" class="max-sm:hidden" /></div>
                <div class="num font-extrabold text-[22px] lg:text-[26px] leading-tight text-credit mt-1">${{ money($owe['credit']['usd'], 0) }}</div>
                <div class="text-[12px] text-muted mt-1.5">{{ trans_choice(':count account|:count accounts', $owe['credit']['n'], ['count' => $owe['credit']['n']]) }}</div>
            </a>
        @endif
        @if ($profit)
            <a href="{{ route('reports.profit', ['from' => $start->toDateString(), 'to' => $end->toDateString()]) }}" wire:navigate class="card p-4 lg:p-5 hover:border-accent/60">
                <div class="flex items-start justify-between gap-2"><div class="text-[12.5px] font-semibold text-muted">{{ __('Net profit in this period') }}</div><x-tone-icon icon="trend" tone="accent" size="w-8 h-8" class="max-sm:hidden" /></div>
                <div class="mt-1"><x-amount :value="$profit['net']" :decimals="0" class="text-[22px] lg:text-[26px] font-extrabold" /> <span class="text-[12px] font-bold text-muted">USD</span></div>
                <div class="text-[12px] text-muted mt-1.5">{{ __('Exchange') }} <b class="num text-ink">${{ money($profit['exchange'], 0) }}</b> · {{ __('Expenses') }} <b class="num text-ink">${{ money($profit['expenses'], 0) }}</b></div>
            </a>
        @else
            <a href="{{ route('journal') }}" wire:navigate class="card p-4 lg:p-5">
                <div class="text-[12.5px] font-semibold text-muted">{{ __('Transactions in this period') }}</div>
                <div class="num font-extrabold text-[26px] leading-tight mt-1">{{ number_format($txCount) }}</div>
            </a>
        @endif
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 lg:gap-5 items-stretch [&>*]:min-w-0 [&>section]:flex [&>section]:flex-col [&>section>.card-body]:flex-1" wire:loading.class="opacity-60">
        {{-- Credit and debit, day by day --}}
        <section class="card xl:col-span-2">
            <div class="card-header flex-wrap gap-y-2">
                <div><h2 class="card-title">{{ __('Credit and debit, day by day') }}</h2><p class="card-subtitle">{{ __('Customers, sarafs and banks') }} · {{ __('all currencies, in dollars') }}</p></div>
                <div class="flex items-center gap-x-4 gap-y-1 flex-wrap text-[12.5px] font-semibold">
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[3px] bg-credit"></span>{{ __('Credit') }} <b class="num">{{ money($totalCr, 0) }}</b></span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[3px] bg-debit"></span>{{ __('Debit') }} <b class="num">{{ money($totalDr, 0) }}</b></span>
                </div>
            </div>
            <div class="card-body flex flex-col" role="img" aria-label="{{ __('Credit and debit, day by day') }}: {{ __('Credit') }} {{ money($totalCr, 0) }}, {{ __('Debit') }} {{ money($totalDr, 0) }} USD">
                @if ($totalCr + $totalDr > 0)
                    <div class="relative flex-1 min-h-[210px]" dir="ltr">
                        @foreach ([1, .5] as $g)
                            <div class="absolute inset-x-0 border-t border-dashed border-line" style="top: {{ (1 - $g) * 100 }}%"><span class="absolute -top-2 start-0 bg-white pe-1 text-[10.5px] text-muted num">{{ $compact($maxFlow * $g) }}</span></div>
                        @endforeach
                        <div class="absolute inset-0 ps-9 flex items-end gap-[3px] sm:gap-1.5 border-b border-line">
                            @foreach ($days as $d)
                                <div class="flex-1 h-full flex items-end justify-center gap-px sm:gap-0.5 min-w-0" title="{{ $d['date']->cal() }} · {{ __('Credit') }} {{ money($d['cr'], 0) }} · {{ __('Debit') }} {{ money($d['dr'], 0) }}">
                                    <div class="flex-1 max-w-[16px] rounded-t-[3px] bg-credit" style="height: {{ $d['cr'] > 0 ? max(1.5, $d['cr'] / $maxFlow * 100) : 0 }}%"></div>
                                    <div class="flex-1 max-w-[16px] rounded-t-[3px] bg-debit" style="height: {{ $d['dr'] > 0 ? max(1.5, $d['dr'] / $maxFlow * 100) : 0 }}%"></div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="ps-9 flex gap-[3px] sm:gap-1.5 mt-1.5" dir="ltr">
                        @foreach ($days as $i => $d)<div class="flex-1 min-w-0 text-center text-[10.5px] text-muted num whitespace-nowrap overflow-visible">@if ($i % $every === 0)<span @class(['max-sm:hidden' => $n > 7 && $i % ($every * 2) !== 0])>{{ $short($d['date']) }}</span>@endif</div>@endforeach
                    </div>
                @else
                    <p class="py-14 text-center text-muted text-[13.5px]">{{ __('Nothing in this period.') }}</p>
                @endif
            </div>
        </section>

        {{-- Cash by currency --}}
        <section class="card">
            <div class="card-header"><div><h2 class="card-title">{{ __('Cash by currency') }}</h2><p class="card-subtitle">{{ __('Share of the till, valued in dollars') }}</p></div></div>
            <div class="card-body">
                @if ($cash->isNotEmpty() && (float) $cashUsd > 0)
                    @php $circ = 2 * M_PI * 42; $offset = 0; @endphp
                    <div class="flex items-center gap-5 flex-wrap justify-center h-full">
                        <svg viewBox="0 0 100 100" class="w-[132px] h-[132px] -rotate-90 shrink-0" role="img" aria-label="{{ __('Cash by currency') }}">
                            <circle cx="50" cy="50" r="42" fill="none" stroke="#EAF0F2" stroke-width="13"/>
                            @foreach ($cash as $i => $c)
                                @php $share = max(0, (float) $c['usd']) / (float) $cashUsd; $len = $share * $circ; @endphp
                                <circle cx="50" cy="50" r="42" fill="none" stroke="{{ $palette[$i % count($palette)] }}" stroke-width="13" stroke-dasharray="{{ round(max(0, $len - 1.2), 2) }} {{ round($circ, 2) }}" stroke-dashoffset="{{ round(-$offset, 2) }}"><title>{{ $c['currency']->code }} {{ round($share * 100) }}%</title></circle>
                                @php $offset += $len; @endphp
                            @endforeach
                        </svg>
                        <ul class="flex-1 min-w-[150px] space-y-1.5 text-[13px]">
                            @foreach ($cash as $i => $c)
                                <li class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-[3px] shrink-0" style="background: {{ $palette[$i % count($palette)] }}"></span>
                                    <span class="font-bold num w-9">{{ $c['currency']->code }}</span><span class="flex-1 text-end num font-semibold">{{ money($c['amount'], 0) }}</span>
                                    <span class="w-10 text-end num text-muted text-[12px]">{{ round(max(0, (float) $c['usd']) / (float) $cashUsd * 100) }}%</span></li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <p class="py-10 text-center text-muted text-[13.5px]">{{ __('The till is empty.') }}</p>
                @endif
            </div>
        </section>

        {{-- Exchange profit --}}
        @if ($canProfit)
            @php
                $pv = array_column($days, 'profit'); $pmax = max(1, ...$pv); $pmin = min(0, ...$pv); $span = max(1, $pmax - $pmin);
                $W = 600; $H = 170; $step = $n > 1 ? $W / ($n - 1) : 0;
                $pts = []; foreach ($pv as $i => $v) { $pts[] = [round($n > 1 ? $i * $step : $W / 2, 1), round($H - ($v - $pmin) / $span * $H, 1)]; }
                $line = implode(' ', array_map(fn ($p) => $p[0].','.$p[1], $pts)); $zero = round($H - (0 - $pmin) / $span * $H, 1);
            @endphp
            <section class="card xl:col-span-2">
                <div class="card-header">
                    <div><h2 class="card-title">{{ __('Exchange profit, day by day') }}</h2><p class="card-subtitle">{{ __('US dollars') }}</p></div>
                    <span class="num font-extrabold text-[17px] {{ array_sum($pv) >= 0 ? 'text-credit' : 'text-debit' }}">${{ money(array_sum($pv), 0) }}</span>
                </div>
                <div class="card-body flex flex-col">
                    @if (array_filter($pv))
                        <div dir="ltr" class="flex-1 flex flex-col">
                            <svg viewBox="-4 -8 {{ $W + 8 }} {{ $H + 16 }}" preserveAspectRatio="none" class="w-full h-0 grow min-h-[180px] overflow-visible" role="img" aria-label="{{ __('Exchange profit, day by day') }}: ${{ money(array_sum($pv), 0) }}">
                                <line x1="0" x2="{{ $W }}" y1="{{ $zero }}" y2="{{ $zero }}" stroke="#DCE4E8" stroke-width="1" vector-effect="non-scaling-stroke"/>
                                @if ($n > 1)
                                    <polygon points="0,{{ $zero }} {{ $line }} {{ $W }},{{ $zero }}" fill="#E8A33D" opacity=".16"/>
                                    <polyline points="{{ $line }}" fill="none" stroke="#C98A22" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                                @endif
                                @foreach ($pts as $i => $p)
                                    <circle cx="{{ $p[0] }}" cy="{{ $p[1] }}" r="{{ $n > 45 ? 0 : 3.5 }}" fill="#fff" stroke="#C98A22" stroke-width="2" vector-effect="non-scaling-stroke"><title>{{ $days[$i]['date']->cal() }} · ${{ money($pv[$i]) }}</title></circle>
                                    <rect x="{{ $p[0] - max(4, $step / 2) }}" y="0" width="{{ max(8, $step) }}" height="{{ $H }}" fill="transparent"><title>{{ $days[$i]['date']->cal() }} · ${{ money($pv[$i]) }}</title></rect>
                                @endforeach
                            </svg>
                            <div class="flex justify-between mt-1 text-[10.5px] text-muted num">
                                @foreach ($days as $i => $d)@if ($i % $every === 0 || $i === $n - 1)<span @class(['max-sm:hidden' => $n > 7 && $i !== $n - 1 && $i % ($every * 2) !== 0])>{{ $short($d['date']) }}</span>@endif @endforeach
                            </div>
                        </div>
                    @else
                        <p class="py-12 text-center text-muted text-[13.5px]">{{ __('No exchange in this period.') }}</p>
                    @endif
                </div>
            </section>
        @endif

        {{-- Kinds of transactions --}}
        <section class="card">
            <div class="card-header"><div><h2 class="card-title">{{ __('Transactions by kind') }}</h2><p class="card-subtitle"><span class="num">{{ number_format($txCount) }}</span> {{ __('in this period') }}</p></div></div>
            <div class="card-body space-y-3">
                @forelse ($byType as $type => $count)
                    <div><div class="flex justify-between text-[13px] mb-1"><span class="font-semibold">{{ __('tx.'.$type) }}</span><span class="num font-bold">{{ number_format($count) }}</span></div>
                        <div class="h-2 rounded-full bg-track overflow-hidden"><div class="h-full rounded-full {{ in_array($type, ['deposit'], true) ? 'bg-credit' : (in_array($type, ['withdrawal', 'expense'], true) ? 'bg-debit' : (str_starts_with($type, 'hawala') ? 'bg-accent' : 'bg-brand')) }}" style="width: {{ round($count / max(1, $byType->max()) * 100) }}%"></div></div></div>
                @empty
                    <p class="py-8 text-center text-muted text-[13.5px]">{{ __('Nothing recorded in this period.') }}</p>
                @endforelse
            </div>
        </section>

        {{-- Recent --}}
        <section class="card xl:col-span-2 overflow-hidden">
            <div class="card-header py-3!"><h2 class="card-title">{{ __('Recent transactions') }}</h2><a href="{{ route('journal') }}" wire:navigate class="text-[13px] font-bold text-brand">{{ __('See all') }}</a></div>
            @forelse ($recent as $tx)
                <x-tx-row :tx="$tx" :show-date="true" />
            @empty
                <div class="px-4 py-10 text-center text-muted text-[14px]">{{ __('Nothing recorded today yet.') }}</div>
            @endforelse
        </section>

        <div class="space-y-4 lg:space-y-5">
            @can('hawalas.view')
                <section class="card overflow-hidden">
                    <div class="card-header py-3!"><h2 class="card-title">{{ __('Hawalas waiting') }}</h2></div>
                    <a href="{{ route('hawalas.index', ['tab' => 'pending']) }}" wire:navigate class="row-link">
                        <x-tone-icon icon="down" tone="accent" size="w-9 h-9" /><span class="flex-1 font-bold text-[13.5px]">{{ __('Incoming, to pay') }}</span>
                        <span class="num font-extrabold text-[17px] {{ $pendingIn ? 'text-accent-ink' : 'text-muted' }}">{{ $pendingIn }}</span>
                    </a>
                    <a href="{{ route('hawalas.index', ['tab' => 'pending']) }}" wire:navigate class="row-link">
                        <x-tone-icon icon="up" tone="brand" size="w-9 h-9" /><span class="flex-1 font-bold text-[13.5px]">{{ __('Outgoing, not confirmed') }}</span>
                        <span class="num font-extrabold text-[17px] text-muted">{{ $pendingOut }}</span>
                    </a>
                </section>
            @endcan
            @if ($canReports)
                @foreach ([[__('Biggest debtors'), $topDebtors, 'debit', 'reports.debtors'], [__('Biggest creditors'), $topCreditors, 'credit', 'reports.creditors']] as [$heading, $list, $tone, $route])
                    <section class="card overflow-hidden">
                        <div class="card-header py-3!"><h2 class="card-title">{{ $heading }} <span class="num text-muted text-[12.5px] font-semibold">USD</span></h2><a href="{{ route('reports.usd-balances') }}" wire:navigate class="text-[13px] font-bold text-brand">{{ __('See all') }}</a></div>
                        @forelse ($list as $r)
                            <a href="{{ route('accounts.show', ['account' => $r->id]) }}" wire:navigate class="row-link py-2">
                                <span class="flex-1 min-w-0 font-semibold text-[13.5px] truncate">{{ $r->name }}</span><span class="num font-extrabold text-[13.5px] {{ $tone === 'debit' ? 'text-debit' : 'text-credit' }}">{{ money(abs($r->usd), 0) }}</span>
                            </a>
                        @empty
                            <div class="px-4 py-6 text-center text-muted text-[13px]">—</div>
                        @endforelse
                    </section>
                @endforeach
            @endif
        </div>
    </div>
</div>
