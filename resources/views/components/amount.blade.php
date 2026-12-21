@props(['value', 'currency' => null, 'arrow' => true, 'decimals' => 2])
{{-- Positive = credit (جمع, green ↑), negative = debit (بنام, red ↓). Colour is never the only signal. --}}
@php $cmp = bccomp((string) $value, '0', 4); @endphp
<span {{ $attributes->merge(['class' => 'num font-bold whitespace-nowrap '.($cmp > 0 ? 'text-credit' : ($cmp < 0 ? 'text-debit' : 'text-muted'))]) }}>@if ($arrow && $cmp !== 0)<span aria-hidden="true">{{ $cmp > 0 ? '↑' : '↓' }}</span>@endif{{ money(ltrim((string) $value, '-'), $decimals) }}@if ($currency)<span class="text-[0.8em] font-semibold opacity-80"> {{ $currency }}</span>@endif</span>
