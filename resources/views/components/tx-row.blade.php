@props(['tx', 'showDate' => false])
@php
    $s = $tx->summary();
    $credit = $s['side'] === 'credit';
    $voided = $tx->status === 'voided';
@endphp
<a href="{{ $s['account'] && ! $s['account']->is_system ? route('accounts.show', $s['account']) : route('journal', ['q' => $tx->number]) }}" wire:navigate
   class="row-link {{ $voided ? 'opacity-60' : '' }}">
    @if ($s['pair'])
        <x-tone-icon icon="exchange" tone="brand" />
    @else
        <span class="tile-icon {{ $credit ? 'bg-credit-soft text-credit' : 'bg-debit-soft text-debit' }} font-extrabold text-[17px]">{{ $credit ? '↑' : '↓' }}</span>
    @endif
    <span class="flex-1 min-w-0">
        <span class="block font-bold text-[14px] truncate {{ $voided ? 'line-through' : '' }}">
            {{ $s['account']?->name ?? '—' }}@if ($s['other']) <span class="text-muted font-semibold">→ {{ $s['other']->name }}</span>@endif
        </span>
        <span class="block text-[12.5px] text-muted truncate">{{ __('tx.'.$tx->type) }}@if ($tx->description) · {{ $tx->description }}@endif</span>
    </span>
    <span class="text-end shrink-0">
        @if ($s['pair'])
            <span class="block num font-extrabold text-[13.5px]"><span class="text-credit">{{ money($s['pair']['in']) }} {{ $s['pair']['in_currency'] }}</span> <span class="text-muted">→</span> <span class="text-debit">{{ money($s['pair']['out']) }} {{ $s['pair']['out_currency'] }}</span></span>
        @else
            <span class="block num font-extrabold text-[14px] {{ $credit ? 'text-credit' : 'text-debit' }}">{{ bccomp($s['amount'], '0', 4) === 0 ? '' : ($credit ? '+' : '−') }}{{ money($s['amount']) }} <span class="text-[11.5px] font-bold">{{ $s['currency'] }}</span></span>
        @endif
        <span class="block text-[11.5px] text-muted num">{{ $showDate ? $tx->posted_at->cal(true) : $tx->posted_at->format('H:i') }}</span>
    </span>
</a>
