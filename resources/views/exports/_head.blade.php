{{-- Company block at the top of every PDF. mPDF: tables only, simple CSS. --}}
@php $rtl = \App\Http\Middleware\SetLocale::isRtl(); $start = $rtl ? 'right' : 'left'; $end = $rtl ? 'left' : 'right'; @endphp
<table width="100%" style="border-bottom:0.9mm solid #0E4A5C;margin-bottom:4mm"><tr>
    @if ($logo)<td width="18mm" style="padding-bottom:3mm"><img src="{{ $logo }}" style="height:15mm;width:auto"></td>@endif
    <td style="padding-bottom:3mm;text-align:{{ $start }}">
        <div style="font-size:16pt;font-weight:bold;color:#14242B">{{ $company }}</div>
        @if ($address)<div style="font-size:8.5pt;color:#56656B">{{ $address }}</div>@endif
        <div style="font-size:8.5pt;color:#56656B">{{ implode('  ·  ', array_map([\App\Support\Export\Pdf::class, 'ltr'], array_filter(array_merge($phones, [$email])))) }}</div>
    </td>
    <td style="padding-bottom:3mm;text-align:{{ $end }};vertical-align:bottom">
        <div style="font-size:15pt;font-weight:bold;color:#0E4A5C">{{ $title }}</div>
        @isset($subtitle)<div style="font-size:9pt;color:#56656B">{{ \App\Support\Export\Pdf::ltr($subtitle) }}</div>@endisset
        @isset($number)<div style="font-size:10pt;font-weight:bold">{{ \App\Support\Export\Pdf::ltr($number) }}</div>@endisset
    </td>
</tr></table>
