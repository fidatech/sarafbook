@props(['name' => '', 'size' => 'w-10 h-10', 'text' => 'text-lg'])
{{-- The company's logo, or the first letter of its name on the brand colour. --}}
@if ($logo = company_logo_url())
    <img src="{{ $logo }}" alt="" {{ $attributes->merge(['class' => "$size rounded-xl object-contain bg-white border border-line shrink-0"]) }}>
@else
    <span {{ $attributes->merge(['class' => "$size rounded-xl bg-brand text-page flex items-center justify-center font-extrabold shrink-0 $text"]) }}>{{ mb_substr($name ?: '?', 0, 1) }}</span>
@endif
