@php $rtl = \App\Http\Middleware\SetLocale::isRtl(); $url = fn (array $q) => route('tx.slip', ['transaction' => $tx] + $q); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Slip') }} #{{ $tx->number }} · {{ $company }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page { size: {{ $narrow ? '80mm auto' : 'A5' }}; margin: {{ $narrow ? '3mm' : '9mm' }}; }
        @media print { body { background: #fff !important; padding: 0 !important; } .slip { box-shadow: none !important; border: 0 !important; margin: 0 !important; max-width: none !important; padding: 0 !important; } }
    </style>
</head>
<body class="py-5 px-3">
<div class="mx-auto mb-3 flex flex-wrap justify-center gap-2 print:hidden" style="max-width: {{ $narrow ? '80mm' : '148mm' }}">
    <button type="button" data-print class="btn-brand btn-sm">{!! icon('print', 'w-4 h-4') !!} {{ __('Print') }}</button>
    <a href="{{ $url(['pdf' => 1] + ($narrow ? ['w' => 80] : [])) }}" target="_blank" class="btn-ghost btn-sm">{!! icon('file', 'w-4 h-4') !!} PDF</a>
    <a href="{{ $url($narrow ? [] : ['w' => 80]) }}" class="btn-ghost btn-sm">{{ $narrow ? 'A5' : '80mm' }}</a>
    @if ($whatsapp)<a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn-soft btn-sm">{!! icon('whatsapp', 'w-4 h-4') !!} WhatsApp</a>@endif
</div>
<main class="slip mx-auto bg-white border border-line rounded-[14px] shadow-sm {{ $narrow ? 'p-3 text-[12px]' : 'p-6 text-[13.5px]' }}" style="max-width: {{ $narrow ? '80mm' : '148mm' }}">
    <header class="flex items-center gap-3 pb-3 border-b-2 border-brand {{ $narrow ? 'flex-col text-center' : '' }}">
        <x-company-badge :name="$company" size="w-12 h-12" />
        <div class="flex-1 min-w-0">
            <div class="font-extrabold {{ $narrow ? 'text-[15px]' : 'text-[18px]' }}">{{ $company }}</div>
            @if ($address)<div class="text-[11.5px] text-muted">{{ $address }}</div>@endif
            <div class="text-[11.5px] text-muted num" dir="ltr">{{ implode(' · ', $phones) }}</div>
        </div>
        <div class="{{ $narrow ? '' : 'text-end' }}">
            <div class="font-extrabold text-brand {{ $narrow ? 'text-[14px]' : 'text-[16px]' }}">{{ $title }}</div>
            <div class="num font-bold" dir="ltr">#{{ $tx->number }}</div>
            <div class="num text-[11.5px] text-muted" dir="ltr">{{ $tx->posted_at->cal(true) }}</div>
        </div>
    </header>

    <section class="my-4 rounded-[12px] {{ $s['pair'] ? 'bg-brand-soft' : ($credit ? 'bg-credit-soft' : 'bg-debit-soft') }} p-4 text-center">
        @if ($s['pair'])
            <div class="text-[12px] font-bold text-muted">{{ __('Exchange') }}</div>
            <div class="num font-extrabold {{ $narrow ? 'text-[16px]' : 'text-[21px]' }}" dir="ltr"><span class="text-credit">{{ money($s['pair']['in']) }} {{ $s['pair']['in_currency'] }}</span> <span class="text-muted">→</span> <span class="text-debit">{{ money($s['pair']['out']) }} {{ $s['pair']['out_currency'] }}</span></div>
        @else
            <div class="text-[12px] font-bold {{ $credit ? 'text-credit-ink' : 'text-debit-ink' }}">{{ $credit ? '↑ '.__('Credit') : '↓ '.__('Debit') }}</div>
            <div class="num font-extrabold {{ $narrow ? 'text-[20px]' : 'text-[27px]' }} {{ $credit ? 'text-credit' : 'text-debit' }}" dir="ltr">{{ money($s['amount']) }} <span class="text-[0.6em]">{{ $s['currency'] }}</span></div>
        @endif
    </section>

    <dl>
        @foreach ($fields as [$label, $value])
            <div class="flex justify-between gap-4 py-1.5 border-b border-divider"><dt class="text-muted shrink-0">{{ $label }}</dt><dd class="font-semibold text-end" style="unicode-bidi: plaintext">{{ $value }}</dd></div>
        @endforeach
        @if ($balance)
            @php $cmp = bccomp($balance[0], '0', 4); @endphp
            <div class="flex justify-between gap-4 py-2 font-extrabold"><dt>{{ __('Balance now') }}</dt>
                <dd class="num {{ $cmp > 0 ? 'text-credit' : ($cmp < 0 ? 'text-debit' : '') }}">{{ money(ltrim($balance[0], '-')) }} {{ $balance[1] }} @if ($cmp !== 0)<span class="text-[0.85em]">({{ $cmp > 0 ? __('Credit') : __('Debit') }})</span>@endif</dd></div>
        @endif
    </dl>
    @if ($tx->status === 'voided')<p class="mt-3 text-center font-extrabold text-debit text-[16px]">{{ __('DELETED') }}</p>@endif

    <footer class="grid grid-cols-2 gap-8 {{ $narrow ? 'mt-8' : 'mt-12' }} text-center text-[11.5px] text-muted">
        <div class="border-t border-ink/40 pt-1.5">{{ __('Customer signature') }}</div>
        <div class="border-t border-ink/40 pt-1.5">{{ __('Cashier signature') }}</div>
    </footer>
    <p class="mt-4 text-center text-[10.5px] text-muted num" dir="ltr">{{ now()->cal(true) }}</p>
</main>
@if (request()->boolean('print'))<script>window.addEventListener('load', () => setTimeout(() => window.print(), 350));</script>@endif
</body>
</html>
