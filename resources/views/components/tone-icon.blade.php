@props(['icon', 'tone' => 'brand', 'size' => 'w-10 h-10'])
@php
$tones = [
    'brand' => 'bg-brand-soft text-brand',
    'accent' => 'bg-accent-soft text-accent-ink',
    'credit' => 'bg-credit-soft text-credit',
    'debit' => 'bg-debit-soft text-debit',
    'muted' => 'bg-chip text-muted',
];
@endphp
<span {{ $attributes->merge(['class' => "$size rounded-xl flex items-center justify-center shrink-0 ".($tones[$tone] ?? $tones['brand'])]) }}>{!! icon($icon, 'w-5 h-5') !!}</span>
