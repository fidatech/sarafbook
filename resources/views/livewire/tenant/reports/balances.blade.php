@php
    $side = $debtors ? 'debtors' : 'creditors';
    $tone = $debtors ? 'debit' : 'credit';
    $q = array_filter(['c' => $cur?->id, 'grade' => $grade ?: null, 'q' => $this->q ?: null]);
@endphp
<div class="space-y-4">
    <x-slot:actions>
        <a href="{{ route($debtors ? 'reports.creditors' : 'reports.debtors') }}" wire:navigate class="btn-ghost btn-sm h-10">{!! icon($debtors ? 'up' : 'down', 'w-4 h-4') !!} {{ $debtors ? __('Creditors') : __('Debtors') }}</a>
    </x-slot:actions>

    {{-- Summary --}}
    <div class="grid grid-cols-2 gap-3 print:hidden">
        <div class="card p-4 border-s-4 {{ $debtors ? 'border-s-debit' : 'border-s-credit' }}">
            <div class="text-[12.5px] font-semibold text-muted">{{ $debtors ? __('They owe us') : __('We owe them') }} · {{ __('All currencies, in dollars') }}</div>
            <div class="num font-extrabold text-[24px] text-{{ $tone }} mt-0.5">${{ money($usd, 0) }}</div>
        </div>
        <div class="card p-4">
            <div class="text-[12.5px] font-semibold text-muted">{{ __('Accounts') }}</div>
            <div class="num font-extrabold text-[24px] mt-0.5">{{ number_format($rows->count()) }}</div>
        </div>
    </div>

    {{-- One button per currency: its total, and a way to list only the accounts of that currency (biggest first) --}}
    <nav class="flex gap-1.5 overflow-x-auto pb-1 print:hidden" aria-label="{{ __('Currency') }}">
        <button type="button" wire:click="$set('currency', '')" @if (! $cur) aria-current="true" @endif
            class="shrink-0 rounded-[12px] border px-3.5 py-2 text-start {{ ! $cur ? 'bg-brand border-brand text-white' : 'bg-white border-line hover:border-brand/40' }}">
            <span class="block text-[12px] font-bold {{ ! $cur ? 'text-white/80' : 'text-muted' }}">{{ __('All currencies') }}</span>
            <span class="block num font-extrabold text-[14.5px]">${{ money($usd, 0) }}</span>
        </button>
        @foreach ($tabs as $c)
            <button type="button" wire:click="$set('currency', '{{ $c->id }}')" @if ($c->id === $cur?->id) aria-current="true" @endif
                class="shrink-0 rounded-[12px] border px-3.5 py-2 text-start {{ $c->id === $cur?->id ? 'bg-brand border-brand text-white' : 'bg-white border-line hover:border-brand/40' }}">
                <span class="block text-[12px] font-bold {{ $c->id === $cur?->id ? 'text-white/80' : 'text-muted' }}">{{ $c->code }} · <span class="num">{{ $totals[$c->id]->n ?? 0 }}</span></span>
                <span class="block num font-extrabold text-[14.5px]">{{ money($totals[$c->id]->total ?? 0, 0) }}</span>
            </button>
        @endforeach
    </nav>

    <div class="card">
        <div class="flex flex-wrap items-center gap-2 p-3 border-b border-divider print:hidden">
            <label class="relative flex-1 min-w-[200px]">
                <span class="absolute inset-y-0 start-3 flex items-center text-muted">{!! icon('search', 'w-4 h-4') !!}</span>
                <input type="search" wire:model.live.debounce.300ms="q" class="input ps-9 h-10" placeholder="{{ __('Name, number or phone') }}" aria-label="{{ __('Search') }}">
            </label>
            <select wire:model.live="grade" class="select h-10 w-auto" aria-label="{{ __('Grade') }}">
                <option value="">{{ __('All grades') }}</option>
                @foreach ($grades as $g)<option value="{{ $g->id }}">{{ $g->code }}</option>@endforeach
            </select>
            <x-export-menu :pdf="route('export.balances', ['side' => $side, 'format' => 'pdf'] + $q)" :excel="route('export.balances', ['side' => $side, 'format' => 'xlsx'] + $q)" />
        </div>
        <div class="overflow-x-auto" wire:loading.class="opacity-60">
            <table class="t min-w-[640px]">
                <thead><tr>
                    <th class="w-10">#</th><th>{{ __('Account') }}</th>
                    @foreach ($columns as $c)<th class="text-end {{ $c->id === $cur?->id ? 'text-ink!' : '' }}"><span class="num">{{ $c->code }}</span>@if ($c->id === $cur?->id) ↓@endif</th>@endforeach
                    <th class="text-end">{{ __('Total') }} $ @unless ($cur)↓@endunless</th><th class="print:hidden w-10"></th>
                </tr></thead>
                <tbody>
                @forelse ($rows as $i => $r)
                    @php
                        $top = $cur?->id ?? array_key_first($r->amounts);
                        $topCode = $columns->firstWhere('id', $top)?->code ?? '';
                        $wa = $debtors ? \App\Support\WhatsApp::link($r->whatsapp ?: $r->phone, \App\Support\WhatsApp::reminderText($r->name, (string) ($r->amounts[$top] ?? '0'), $topCode)) : \App\Support\WhatsApp::link($r->whatsapp ?: $r->phone);
                    @endphp
                    <tr class="hover:bg-[#F8FAFB]" wire:key="b-{{ $r->id }}">
                        <td class="num text-muted">{{ $i + 1 }}</td>
                        <td><a href="{{ route('accounts.show', ['account' => $r->id, 'c' => $top]) }}" wire:navigate class="font-bold hover:text-brand">{{ $r->name }}</a>
                            <span class="block text-[12px] text-muted">{{ __('account.'.$r->type) }} · <span class="num">#{{ $r->number }}</span>@if ($r->phone) · <span class="num" dir="ltr">{{ $r->phone }}</span>@endif</span></td>
                        @foreach ($columns as $c)
                            {{-- a dash where this account is not on this side in that currency --}}
                            <td class="text-end num {{ isset($r->amounts[$c->id]) ? 'font-extrabold text-'.$tone : 'text-muted' }}">{{ isset($r->amounts[$c->id]) ? money($r->amounts[$c->id]) : '-' }}</td>
                        @endforeach
                        <td class="text-end num font-bold">{{ money($r->usd) }}</td>
                        <td class="text-end whitespace-nowrap print:hidden">
                            @if ($wa)<a href="{{ $wa }}" target="_blank" rel="noopener" class="act-btn act-wa" title="{{ $debtors ? __('Send a reminder on WhatsApp') : __('WhatsApp') }}" aria-label="{{ __('WhatsApp') }} {{ $r->name }}">{!! icon('whatsapp', 'w-4 h-4') !!}</a>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $columns->count() + 4 }}" class="text-center text-muted py-12">{{ $debtors ? __('Nobody owes you.') : __('You owe nobody.') }}</td></tr>
                @endforelse
                </tbody>
                @if ($rows->isNotEmpty())
                    <tfoot><tr><td></td><td>{{ __('Total') }} · <span class="num">{{ $rows->count() }}</span></td>
                        @foreach ($columns as $c)<td class="text-end num text-{{ $tone }}">{{ money($sums[$c->id] ?? 0) }}</td>@endforeach
                        <td class="text-end num">{{ money($listUsd) }}</td><td class="print:hidden"></td></tr></tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
