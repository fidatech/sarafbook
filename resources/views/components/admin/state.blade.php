@props(['state'])
@php
$map = [
    'active' => ['bg-credit-soft text-credit-ink', __('Active')],
    'trial' => ['bg-brand-soft text-brand', __('Trial')],
    'ends_soon' => ['bg-accent-soft text-accent-ink', __('Ends soon')],
    'expired' => ['bg-debit-soft text-debit-ink', __('Expired')],
    'suspended' => ['bg-chip text-muted', __('Suspended')],
    'unpaid' => ['bg-accent-soft text-accent-ink', __('Unpaid')],
    'paid' => ['bg-credit-soft text-credit-ink', __('Paid')],
    'cancelled' => ['bg-chip text-muted', __('Cancelled')],
    'open' => ['bg-debit-soft text-debit-ink', __('Waiting for us')],
    'answered' => ['bg-brand-soft text-brand', __('Answered')],
    'closed' => ['bg-chip text-muted', __('Closed')],
    'pending' => ['bg-accent-soft text-accent-ink', __('Pending')],
    'confirmed' => ['bg-credit-soft text-credit-ink', __('Confirmed')],
    'rejected' => ['bg-chip text-muted', __('Rejected')],
    'new' => ['bg-accent-soft text-accent-ink', __('New')],
    'contacted' => ['bg-credit-soft text-credit-ink', __('Contacted')],
];
[$cls, $label] = $map[$state] ?? ['bg-chip text-muted', $state];
@endphp
<span {{ $attributes->merge(['class' => "chip whitespace-nowrap $cls"]) }}><span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span>{{ $label }}</span>
