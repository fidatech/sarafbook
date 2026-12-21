@php
    $rtl = \App\Http\Middleware\SetLocale::isRtl();
    $t = $doc->tenant;
    $methods = \App\Models\Central\Payment::METHODS;
    $isInv = $kind === 'invoice';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $isInv ? __('Invoice') : __('Receipt') }} {{ $doc->number }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>@page { size: A4; margin: 14mm; } body { background: #F1F5F7; } @media print { body { background: #fff; } .sheet { box-shadow: none !important; border: 0 !important; margin: 0 !important; } }</style>
</head>
<body class="py-6 px-3">
<div class="max-w-[820px] mx-auto mb-3 flex justify-end gap-2 print:hidden">
    <button type="button" data-print class="btn-brand btn-sm">{!! icon('print', 'w-4 h-4') !!} {{ __('Print') }}</button>
</div>
<div class="sheet max-w-[820px] mx-auto bg-white border border-line rounded-[14px] shadow-sm p-8 sm:p-10 text-[14px]">
    <div class="flex items-start justify-between gap-6 pb-6 border-b-2 border-brand">
        <div class="flex items-center gap-3">
            <img src="/img/icon.svg" class="w-14 h-14 rounded-xl" alt="">
            <div><div class="font-extrabold text-[20px]">{{ $co['company_name'] }}</div>
                <div class="text-[12.5px] text-muted">{{ $co['company_address'] }}</div>
                <div class="text-[12.5px] text-muted num" dir="ltr">{{ $co['company_phone'] }} · {{ $co['company_email'] }}</div></div>
        </div>
        <div class="text-end">
            <div class="font-extrabold text-[24px] text-brand uppercase">{{ $isInv ? __('Invoice') : __('Receipt') }}</div>
            <div class="num font-bold" dir="ltr">{{ $doc->number }}</div>
            @if ($isInv)<x-admin.state :state="$doc->status" class="mt-1" />@endif
        </div>
    </div>

    <div class="grid grid-cols-2 gap-6 py-6">
        <div>
            <div class="text-[12px] font-bold text-muted uppercase mb-1">{{ $isInv ? __('Bill to') : __('Received from') }}</div>
            <div class="font-extrabold text-[16px]">{{ $t->name }}</div>
            @if ($t->owner_name)<div>{{ $t->owner_name }}</div>@endif
            <div class="text-muted num" dir="ltr">{{ $t->owner_phone ?? $t->phone }}</div>
            <div class="text-muted num" dir="ltr">{{ $t->domains->first()?->domain }}</div>
        </div>
        <dl class="text-end space-y-1">
            @if ($isInv)
                <div><dt class="inline text-muted">{{ __('Date') }}:</dt> <dd class="inline font-bold num" dir="ltr">{{ $doc->created_at->format('Y-m-d') }}</dd></div>
                <div><dt class="inline text-muted">{{ __('Due') }}:</dt> <dd class="inline font-bold num" dir="ltr">{{ $doc->due_on?->format('Y-m-d') }}</dd></div>
                <div><dt class="inline text-muted">{{ __('Period') }}:</dt> <dd class="inline font-bold num" dir="ltr">{{ $doc->from_date->format('Y-m-d') }} → {{ $doc->to_date->format('Y-m-d') }}</dd></div>
            @else
                <div><dt class="inline text-muted">{{ __('Date') }}:</dt> <dd class="inline font-bold num" dir="ltr">{{ $doc->paid_on->format('Y-m-d') }}</dd></div>
                <div><dt class="inline text-muted">{{ __('Method') }}:</dt> <dd class="inline font-bold">{{ __($methods[$doc->method] ?? $doc->method) }}</dd></div>
                @if ($doc->reference)<div><dt class="inline text-muted">{{ __('Reference') }}:</dt> <dd class="inline font-bold num">{{ $doc->reference }}</dd></div>@endif
                @if ($doc->invoice)<div><dt class="inline text-muted">{{ __('For invoice') }}:</dt> <dd class="inline font-bold num" dir="ltr">{{ $doc->invoice->number }}</dd></div>@endif
            @endif
        </dl>
    </div>

    <table class="t border border-line rounded-[10px] overflow-hidden">
        <thead><tr><th>{{ __('Description') }}</th><th class="text-end w-40">{{ __('Amount (USD)') }}</th></tr></thead>
        <tbody>
        @if ($isInv)
            @foreach ($doc->lines ?? [] as $l)<tr><td>{{ $l['label'] }}</td><td class="text-end num">${{ money($l['amount']) }}</td></tr>@endforeach
        @else
            <tr><td>{{ $doc->invoice ? __('Payment of invoice :n', ['n' => $doc->invoice->number]) : __('Subscription payment') }}@if ($doc->months) · {{ trans_choice(':count month|:count months', $doc->months, ['count' => $doc->months]) }}@endif</td><td class="text-end num">${{ money($doc->amount) }}</td></tr>
        @endif
        </tbody>
        <tfoot><tr><td class="text-end">{{ __('Total') }}</td><td class="text-end num text-[16px]">${{ money($isInv ? $doc->total : $doc->amount) }}</td></tr></tfoot>
    </table>
    @if ($isInv && $doc->payments->whereNull('cancelled_at')->isNotEmpty())
        <p class="mt-3 text-end text-credit font-bold">{{ __('Paid') }}: ${{ money($doc->payments->whereNull('cancelled_at')->sum('amount')) }}</p>
    @endif
    @if ($doc->note)<p class="mt-5 text-[13px]"><b>{{ __('Note') }}:</b> {{ $doc->note }}</p>@endif
    @if ($isInv && $co['bank_details'])<div class="mt-6 p-4 rounded-[10px] bg-page text-[13px] whitespace-pre-line"><b>{{ __('How to pay') }}</b>
{{ $co['bank_details'] }}</div>@endif
    @if ($doc->cancelled_at ?? false)<p class="mt-6 text-center font-extrabold text-debit text-[18px]">{{ __('CANCELLED') }}</p>@endif
    <p class="mt-8 pt-4 border-t border-divider text-center text-[12.5px] text-muted">{{ $co['invoice_note'] }}</p>
</div>
</body>
</html>
