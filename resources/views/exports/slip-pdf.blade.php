@php $rtl = \App\Http\Middleware\SetLocale::isRtl(); $start = $rtl ? 'right' : 'left'; $end = $rtl ? 'left' : 'right'; $color = $s['pair'] ? '#0E4A5C' : ($credit ? '#15803D' : '#DC2626'); $soft = $s['pair'] ? '#E2EEF1' : ($credit ? '#E3EFE7' : '#FDE7E7'); @endphp
<html><body dir="{{ $rtl ? 'rtl' : 'ltr' }}" style="font-family:vazirmatn;color:#14242B;font-size:{{ $narrow ? '8.5pt' : '10pt' }}">
@if ($narrow)
    <div style="text-align:center;border-bottom:0.5mm solid #0E4A5C;padding-bottom:2mm">
        <div style="font-size:12pt;font-weight:bold">{{ $company }}</div>
        @if ($address)<div style="font-size:7.5pt;color:#56656B">{{ $address }}</div>@endif
        <div style="font-size:7.5pt;color:#56656B">{{ implode(' · ', array_map([\App\Support\Export\Pdf::class, 'ltr'], $phones)) }}</div>
        <div style="font-size:10.5pt;font-weight:bold;color:#0E4A5C;margin-top:1.5mm">{{ $title }} {{ \App\Support\Export\Pdf::ltr($number) }}</div>
        <div style="font-size:7.5pt;color:#56656B">{{ \App\Support\Export\Pdf::ltr($tx->posted_at->cal(true)) }}</div>
    </div>
@else
    @include('exports._head')
    <div style="text-align:{{ $end }};font-size:9pt;color:#56656B;margin-top:-2mm">{{ \App\Support\Export\Pdf::ltr($tx->posted_at->cal(true)) }}</div>
@endif
<table width="100%" style="margin:4mm 0"><tr><td style="background:{{ $soft }};text-align:center;padding:4mm">
    @if ($s['pair'])
        <div style="font-size:8.5pt;color:#56656B;font-weight:bold">{{ __('Exchange') }}</div>
        <div style="font-size:{{ $narrow ? '12pt' : '16pt' }};font-weight:bold">{{ \App\Support\Export\Pdf::ltr(money($s['pair']['in']).' '.$s['pair']['in_currency'].' → '.money($s['pair']['out']).' '.$s['pair']['out_currency']) }}</div>
    @else
        <div style="font-size:8.5pt;color:{{ $color }};font-weight:bold">{{ $credit ? __('Credit') : __('Debit') }}</div>
        <div style="font-size:{{ $narrow ? '15pt' : '20pt' }};font-weight:bold;color:{{ $color }}">{{ \App\Support\Export\Pdf::ltr(money($s['amount']).' '.$s['currency']) }}</div>
    @endif
</td></tr></table>
<table width="100%" style="border-collapse:collapse">
    @foreach ($fields as [$label, $value])
        <tr><td style="padding:1.8mm 0;border-bottom:0.2mm solid #DCE4E8;color:#56656B;text-align:{{ $start }}" width="35%">{{ \App\Support\Export\Pdf::ltr($label) }}</td>
            <td style="padding:1.8mm 0;border-bottom:0.2mm solid #DCE4E8;font-weight:bold;text-align:{{ $end }}">{{ \App\Support\Export\Pdf::ltr($value) }}</td></tr>
    @endforeach
    @if ($balance)
        @php $cmp = bccomp($balance[0], '0', 4); @endphp
        <tr><td style="padding:2.5mm 0;font-weight:bold;text-align:{{ $start }}">{{ __('Balance now') }}</td>
            <td style="padding:2.5mm 0;font-weight:bold;text-align:{{ $end }};color:{{ $cmp > 0 ? '#15803D' : ($cmp < 0 ? '#DC2626' : '#14242B') }}">{{ \App\Support\Export\Pdf::ltr(money(ltrim($balance[0], '-')).' '.$balance[1]) }}{{ $cmp !== 0 ? ' ('.($cmp > 0 ? __('Credit') : __('Debit')).')' : '' }}</td></tr>
    @endif
</table>
@if ($tx->status === 'voided')<div style="text-align:center;color:#DC2626;font-weight:bold;font-size:13pt;margin-top:4mm">{{ __('DELETED') }}</div>@endif
<table width="100%" style="margin-top:{{ $narrow ? '12mm' : '18mm' }};font-size:8pt;color:#56656B"><tr>
    <td width="42%" style="border-top:0.3mm solid #56656B;text-align:center;padding-top:1.5mm">{{ __('Customer signature') }}</td><td width="16%"></td>
    <td width="42%" style="border-top:0.3mm solid #56656B;text-align:center;padding-top:1.5mm">{{ __('Cashier signature') }}</td>
</tr></table>
</body></html>
