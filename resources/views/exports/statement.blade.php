{{-- Account statement as a bank prints it. mPDF: tables only, simple CSS. --}}
@php
    $rtl = \App\Http\Middleware\SetLocale::isRtl(); $start = $rtl ? 'right' : 'left'; $end = $rtl ? 'left' : 'right';
    $L = fn ($v) => \App\Support\Export\Pdf::ltr($v);
    $ink = fn (int $sign) => $sign > 0 ? '#15803D' : ($sign < 0 ? '#DC2626' : '#56656B');
@endphp
<html><body dir="{{ $rtl ? 'rtl' : 'ltr' }}" style="font-family:vazirmatn;color:#14242B">
@include('exports._head')

{{-- who and what --}}
<table width="100%" style="border-collapse:collapse;margin-bottom:4mm"><tr>
    <td width="56%" style="border:0.25mm solid #DCE4E8;padding:3mm 3.5mm;vertical-align:top">
        <div style="font-size:7.5pt;font-weight:bold;color:#56656B">{{ __('Account holder') }}</div>
        <div style="font-size:14pt;font-weight:bold">{{ $account->name }}</div>
        <div style="font-size:9pt;color:#56656B">{{ __('Account number') }}: <span style="color:#14242B;font-weight:bold">{{ $L('#'.$account->number) }}</span> · {{ __('account.'.$account->type) }}</div>
        @if ($account->phone)<div style="font-size:9pt;color:#56656B">{{ __('Phone') }}: {{ $L($account->phone) }}</div>@endif
    </td>
    <td width="2%"></td>
    <td width="42%" style="border:0.25mm solid #DCE4E8;background:#F1F5F7;padding:3mm 3.5mm;vertical-align:top;font-size:9pt;line-height:1.75">
        <table width="100%" style="font-size:9pt">
            <tr><td style="color:#56656B">{{ __('Period') }}</td><td style="text-align:{{ $end }};font-weight:bold">{{ $L($period) }}</td></tr>
            <tr><td style="color:#56656B">{{ __('Currency') }}</td><td style="text-align:{{ $end }};font-weight:bold">{{ $L($currencyLabel) }}</td></tr>
            <tr><td style="color:#56656B">{{ __('Statement date') }}</td><td style="text-align:{{ $end }};font-weight:bold">{{ $L(now()->cal(true)) }}</td></tr>
            <tr><td style="color:#56656B">{{ __('Entries') }}</td><td style="text-align:{{ $end }};font-weight:bold">{{ count($lines) }}</td></tr>
        </table>
    </td>
</tr></table>

{{-- summary: one line per currency --}}
<div style="font-size:10pt;font-weight:bold;color:#0E4A5C;margin-bottom:1.5mm">{{ __('Summary') }}</div>
<table width="100%" style="border-collapse:collapse;font-size:9pt;margin-bottom:5mm">
    <thead><tr>
        <th width="12%" style="background:#0E4A5C;color:#fff;padding:2.2mm 2mm;text-align:{{ $start }}">{{ __('Currency') }}</th>
        @if ($withOpening)<th style="background:#0E4A5C;color:#fff;padding:2.2mm 2mm;text-align:{{ $end }}">{{ __('Opening balance') }}</th>@endif
        <th style="background:#15803D;color:#fff;padding:2.2mm 2mm;text-align:{{ $end }}">{{ __('Total credit') }}</th>
        <th style="background:#DC2626;color:#fff;padding:2.2mm 2mm;text-align:{{ $end }}">{{ __('Total debit') }}</th>
        <th style="background:#0E4A5C;color:#fff;padding:2.2mm 2mm;text-align:{{ $end }}">{{ __('Closing balance') }}</th>
    </tr></thead>
    <tbody>
    @forelse ($summary as $s)
        <tr>
            <td style="padding:2mm;border-bottom:0.2mm solid #DCE4E8;font-weight:bold">{{ $s['code'] }}</td>
            @if ($withOpening)<td style="padding:2mm;border-bottom:0.2mm solid #DCE4E8;text-align:{{ $end }};white-space:nowrap">{{ $L($s['opening']) }} <span style="font-size:7.5pt;color:#56656B">{{ $s['openingSide'] }}</span></td>@endif
            <td style="padding:2mm;border-bottom:0.2mm solid #DCE4E8;text-align:{{ $end }};white-space:nowrap;color:#15803D;font-weight:bold">{{ $L($s['credit']) }}</td>
            <td style="padding:2mm;border-bottom:0.2mm solid #DCE4E8;text-align:{{ $end }};white-space:nowrap;color:#DC2626;font-weight:bold">{{ $L($s['debit']) }}</td>
            <td style="padding:2mm;border-bottom:0.2mm solid #DCE4E8;text-align:{{ $end }};white-space:nowrap;background:#F8FAFB;color:{{ $ink($s['sign']) }};font-weight:bold;font-size:10pt">{{ $L($s['closing']) }} <span style="font-size:7.5pt">{{ $s['side'] }}</span></td>
        </tr>
    @empty
        <tr><td colspan="5" style="padding:5mm;text-align:center;color:#56656B">—</td></tr>
    @endforelse
    </tbody>
</table>

{{-- every line, with the balance of its currency after it --}}
<div style="font-size:10pt;font-weight:bold;color:#0E4A5C;margin-bottom:1.5mm">{{ __('Transactions') }}</div>
<table width="100%" style="border-collapse:collapse;font-size:8.5pt" repeat_header="1">
    <thead><tr>
        <th width="15%" style="background:#0E4A5C;color:#fff;padding:2.2mm 2mm;text-align:{{ $start }}">{{ __('Date') }}</th>
        <th width="8%" style="background:#0E4A5C;color:#fff;padding:2.2mm 2mm;text-align:{{ $start }}">#</th>
        <th width="29%" style="background:#0E4A5C;color:#fff;padding:2.2mm 2mm;text-align:{{ $start }}">{{ __('Description') }}</th>
        <th width="15%" style="background:#15803D;color:#fff;padding:2.2mm 2mm;text-align:{{ $end }}">{{ __('Credit') }}</th>
        <th width="15%" style="background:#DC2626;color:#fff;padding:2.2mm 2mm;text-align:{{ $end }}">{{ __('Debit') }}</th>
        <th width="18%" style="background:#0E4A5C;color:#fff;padding:2.2mm 2mm;text-align:{{ $end }}">{{ __('Balance') }}</th>
    </tr></thead>
    <tbody>
    @forelse ($lines as $i => $l)
        @php $bg = $i % 2 ? 'background:#F8FAFB;' : ''; @endphp
        <tr>
            <td style="padding:1.7mm 2mm;border-bottom:0.2mm solid #DCE4E8;{{ $bg }}white-space:nowrap">{{ $L($l['date']) }}</td>
            <td style="padding:1.7mm 2mm;border-bottom:0.2mm solid #DCE4E8;{{ $bg }}color:#56656B">{{ $L($l['number']) }}</td>
            <td style="padding:1.7mm 2mm;border-bottom:0.2mm solid #DCE4E8;{{ $bg }}">{{ $L($l['description'] !== '' ? $l['description'] : $l['type']) }}@if ($l['description'] !== '')<br><span style="font-size:7.5pt;color:#56656B">{{ $l['type'] }}</span>@endif</td>
            <td style="padding:1.7mm 2mm;border-bottom:0.2mm solid #DCE4E8;{{ $bg }}text-align:{{ $end }};white-space:nowrap;color:#15803D;font-weight:bold">{{ $L($l['credit']) }}</td>
            <td style="padding:1.7mm 2mm;border-bottom:0.2mm solid #DCE4E8;{{ $bg }}text-align:{{ $end }};white-space:nowrap;color:#DC2626;font-weight:bold">{{ $L($l['debit']) }}</td>
            <td style="padding:1.7mm 2mm;border-bottom:0.2mm solid #DCE4E8;{{ $bg }}text-align:{{ $end }};white-space:nowrap;color:{{ $ink($l['sign']) }};font-weight:bold">{{ $L($l['balance']) }} <span style="font-size:7pt">{{ $l['side'] }}</span></td>
        </tr>
    @empty
        <tr><td colspan="6" style="padding:8mm;text-align:center;color:#56656B">{{ __('No transactions in this period.') }}</td></tr>
    @endforelse
    </tbody>
</table>

{{-- where the account stands --}}
@if ($summary)
    <table width="100%" style="border-collapse:collapse;margin-top:5mm"><tr>
        <td style="border:0.6mm solid #0E4A5C;padding:3mm 4mm">
            <table width="100%"><tr>
                <td style="font-size:10pt;font-weight:bold">{{ __('Closing balance') }} · {{ $L(now()->cal()) }}</td>
                <td style="text-align:{{ $end }};font-size:11pt;font-weight:bold">
                    @foreach ($summary as $s)<span style="color:{{ $ink($s['sign']) }}">{{ $L($s['closing']) }} {{ $s['side'] }}</span>@if (! $loop->last) &nbsp;·&nbsp; @endif @endforeach
                </td>
            </tr></table>
            <table width="100%" style="border-top:0.2mm solid #DCE4E8;margin-top:2mm"><tr>
                <td style="font-size:9.5pt;padding-top:2mm">{{ __('Final balance in dollars') }} <span style="font-size:7.5pt;color:#56656B">· {{ __('Every balance valued at today\'s rate.') }}</span></td>
                <td style="text-align:{{ $end }};font-size:12pt;font-weight:bold;padding-top:2mm;color:{{ $ink(bccomp($usd, '0', 2)) }}">{{ $L(money(ltrim($usd, '-')).' USD') }} {{ $usdSide }}</td>
            </tr></table>
        </td>
    </tr></table>
@endif
@if ($note)<div style="margin-top:3mm;font-size:8.5pt;color:#56656B;text-align:center">{{ $note }}</div>@endif
<div style="margin-top:2mm;font-size:7.5pt;color:#56656B;text-align:center">{{ __('Please check this statement and tell us within 15 days if anything does not match your records.') }}</div>

<table width="100%" style="margin-top:14mm;font-size:8.5pt"><tr>
    <td width="30%" style="text-align:center;border-top:0.3mm solid #14242B;padding-top:1.5mm">{{ __('Prepared by') }}@if (auth()->user()) · {{ auth()->user()->name }}@endif</td>
    <td width="40%"></td>
    <td width="30%" style="text-align:center;border-top:0.3mm solid #14242B;padding-top:1.5mm">{{ __('Confirmed by the account holder') }}</td>
</tr></table>
</body></html>
