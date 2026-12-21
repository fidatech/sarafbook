@php
    $what = function ($tx) {
        $s = $tx->summary();
        $amount = $s['pair'] ? money($s['pair']['in']).' '.$s['pair']['in_currency'].' → '.money($s['pair']['out']).' '.$s['pair']['out_currency'] : money($s['amount']).' '.$s['currency'];

        return ['account' => ($s['account']?->name ?? '—').($s['other'] ? ' → '.$s['other']->name : ''), 'amount' => $amount, 'credit' => $s['side'] === 'credit', 'pair' => (bool) $s['pair']];
    };
@endphp
<div class="space-y-3 lg:space-y-4">
    <section class="card p-3 print:hidden" aria-label="{{ __('Filters') }}">
        <div class="grid grid-cols-2 lg:grid-cols-[auto_minmax(0,220px)_minmax(0,1fr)] gap-2.5 items-end">
            <div class="col-span-2 lg:col-span-1"><span class="field-label">{{ $updated ? __('Changed between') : __('Deleted between') }}</span><x-date-range from="from" to="to" /></div>
            <label><span class="field-label">{{ __('User') }}</span>
                <select wire:model.live="user" class="select"><option value="">{{ __('All users') }}</option>@foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></label>
            <label class="relative"><span class="field-label">{{ __('Search') }}</span>
                <input type="search" wire:model.live.debounce.400ms="q" class="input ps-10" placeholder="{{ __('Account, description, reason or number') }}">
                <span class="absolute bottom-0 h-[40px] max-lg:h-[46px] start-3 flex items-center text-muted pointer-events-none">{!! icon('search', 'w-[18px] h-[18px]') !!}</span></label>
        </div>
    </section>

    <section class="card overflow-hidden" wire:loading.class="opacity-60">
        <div class="card-header py-3!"><div><h2 class="card-title">{{ $updated ? __('Updated entries') : __('Deleted entries') }} <span class="num text-muted text-[13px] font-semibold">({{ number_format($rows->total()) }})</span></h2>
            <p class="card-subtitle">{{ $updated ? __('What each entry was before it was changed, and what it is now.') : __('Deleted entries are out of every balance but stay here; they can be put back.') }}</p></div></div>
        @if ($rows->isEmpty())
            <div class="px-4 py-14 text-center text-muted text-[14px]">{{ $updated ? __('No entry has been changed.') : __('No entry has been deleted.') }}</div>
        @else
            <div class="overflow-x-auto">
                <table class="t min-w-[760px]">
                    <thead><tr>
                        <th class="w-[70px]">#</th><th>{{ __('Date') }}</th><th>{{ __('Account') }}</th><th>{{ __('Type') }}</th>
                        <th class="text-end">{{ $updated ? __('Before') : __('Amount') }}</th>
                        @if ($updated)<th class="text-end">{{ __('Now') }}</th>@else<th>{{ __('Reason') }}</th>@endif
                        <th>{{ $updated ? __('Changed by') : __('Deleted by') }}</th><th class="w-[90px] print:hidden"></th>
                    </tr></thead>
                    <tbody>
                        @foreach ($rows as $tx)
                            @php $w = $what($tx); $newNumber = $updated ? (int) preg_replace('/\D+/', '', (string) strstr((string) $tx->void_reason, '#')) : 0; $new = $updated ? ($replacements[$newNumber] ?? null) : null; $nw = $new ? $what($new) : null; @endphp
                            <tr wire:key="ch-{{ $tx->id }}" class="hover:bg-[#F8FAFB]">
                                <td class="num text-muted">{{ $tx->number }}</td>
                                <td class="num whitespace-nowrap" dir="ltr">{{ $tx->posted_at->cal() }} <span class="text-muted text-[12px]">{{ $tx->posted_at->format('H:i') }}</span></td>
                                <td class="font-bold">{{ $w['account'] }}@if ($tx->description)<span class="block text-[12px] text-muted font-normal">{{ $tx->description }}</span>@endif
                                    @if ($nw && ($nw['account'] !== $w['account'] || $new->description !== $tx->description))<span class="block text-[12px] text-brand font-semibold">→ {{ $nw['account'] }}@if ($new->description) · {{ $new->description }}@endif</span>@endif</td>
                                <td><span class="chip whitespace-nowrap bg-chip text-ink">{{ __('tx.'.$tx->type) }}</span></td>
                                <td class="text-end num font-extrabold whitespace-nowrap {{ $updated ? 'text-muted line-through' : ($w['pair'] ? 'text-ink' : ($w['credit'] ? 'text-credit' : 'text-debit')) }}">{{ $w['amount'] }}</td>
                                @if ($updated)
                                    <td class="text-end num font-extrabold whitespace-nowrap {{ $nw ? ($nw['credit'] ? 'text-credit' : 'text-debit') : 'text-muted' }}">{{ $nw['amount'] ?? '—' }}@if ($new)<span class="block text-[11.5px] font-semibold text-muted">#{{ $new->number }}@if ($new->status === 'voided') · {{ __('deleted later') }}@endif</span>@endif</td>
                                @else
                                    <td class="text-muted text-[12.5px] max-w-[220px]">{{ $tx->void_reason ?: '—' }}</td>
                                @endif
                                <td class="text-[12.5px] whitespace-nowrap">{{ $tx->voider?->name ?? '—' }}<span class="block text-muted num" dir="ltr">{{ $tx->voided_at ? cal_date($tx->voided_at, true) : '' }}</span></td>
                                <td class="print:hidden"><div class="flex justify-end gap-1 -my-1.5">
                                    <a href="{{ route('tx.slip', ['transaction' => $new ?? $tx, 'print' => 1]) }}" target="_blank" rel="noopener" class="act-btn act-print" title="{{ __('Print slip') }}" aria-label="{{ __('Print slip') }} #{{ ($new ?? $tx)->number }}">{!! icon('print', 'w-4 h-4') !!}</a>
                                    @if (! $updated) @can('transactions.void')
                                        <button type="button" wire:click="restore({{ $tx->id }})" wire:confirm="{{ __('Restore this transaction?') }}" class="act-btn act-undo" title="{{ __('Restore') }}" aria-label="{{ __('Restore') }} #{{ $tx->number }}">{!! icon('undo', 'w-4 h-4') !!}</button>
                                    @endcan @endif
                                </div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
    <div class="flex justify-end print:hidden">{{ $rows->onEachSide(1)->links('components.pager') }}</div>
</div>
