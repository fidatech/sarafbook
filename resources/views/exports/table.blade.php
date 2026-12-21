@php $ink = ['credit' => 'color:#15803D;font-weight:bold;', 'debit' => 'color:#DC2626;font-weight:bold;']; $rowTones ??= []; $footTones ??= []; $tones ??= []; $boldLast ??= 0; $bands ??= null; $nRows = count($rows);
    $rtl = \App\Http\Middleware\SetLocale::isRtl(); $side = fn ($a) => $a === 'r' ? ($rtl ? 'left' : 'right') : ($rtl ? 'right' : 'left'); @endphp
<html><body dir="{{ $rtl ? 'rtl' : 'ltr' }}" style="font-family:vazirmatn;color:#14242B">
@include('exports._head')
{{-- facts of the paper (account, period, counts) as a strip of boxes, the way the manufacturing ERP papers show them --}}
@php
    $boxes = []; $notes = [];
    foreach ($meta as $m) { [$l, $v] = array_pad(explode(': ', $m, 2), 2, null); $v === null ? $notes[] = $m : $boxes[] = [$l, $v]; }
@endphp
@foreach (array_chunk($boxes, 4) as $chunk)
    <table width="100%" style="border-collapse:collapse;margin-bottom:{{ $loop->last ? '4mm' : '0' }}"><tr>
        @foreach ($chunk as $k => [$l, $v])
            <td width="{{ floor(100 / count($chunk)) }}%" style="border:0.25mm solid #DCE4E8;padding:2.2mm 3mm;{{ $k === count($chunk) - 1 && $loop->parent->last ? 'background:#F1F5F7;' : '' }}">
                <div style="font-size:7.5pt;font-weight:bold;color:#56656B">{{ $l }}</div>
                <div style="font-size:10.5pt;font-weight:bold;color:#14242B">{{ \App\Support\Export\Pdf::ltr($v) }}</div>
            </td>
        @endforeach
    </tr></table>
@endforeach
@foreach ($notes as $m)<div style="font-size:8.5pt;color:#56656B;margin-bottom:2mm">{{ \App\Support\Export\Pdf::ltr($m) }}</div>@endforeach
<table width="100%" style="border-collapse:collapse;font-size:9pt" repeat_header="1">
    <thead><tr>
        @foreach ($cols as [$label, $align, $w])
            <th width="{{ $w }}%" style="background:#0E4A5C;color:#fff;padding:2.4mm 2mm;font-size:8.5pt;text-align:{{ $side($align) }};font-weight:bold;{{ ($tones[$loop->index] ?? '') === 'credit' ? 'background:#15803D;' : (($tones[$loop->index] ?? '') === 'debit' ? 'background:#DC2626;' : '') }}">{{ \App\Support\Export\Pdf::ltr($label) }}</th>
        @endforeach
    </tr></thead>
    <tbody>
    @forelse ($rows as $i => $r)
        <tr>
            @foreach ($r as $j => $v)
                <td style="padding:1.6mm 2mm;border-bottom:0.2mm solid #DCE4E8;text-align:{{ $side($cols[$j][1]) }};{{ $i >= $nRows - $boldLast ? 'background:#E2EEF1;font-weight:bold;border-top:0.3mm solid #0E4A5C;' : (isset($bands[$i]) ? ($bands[$i] ? 'background:#E9F3F5;' : 'background:#FFFFFF;').(($bands[$i - 1] ?? null) !== $bands[$i] ? 'border-top:0.35mm solid #0E4A5C;' : '') : ($i % 2 ? 'background:#F8FAFB;' : '')) }}{{ $cols[$j][1] === 'r' ? 'white-space:nowrap;' : '' }}{{ $ink[$rowTones[$i][$j] ?? ''] ?? '' }}">{{ \App\Support\Export\Pdf::ltr($v) }}</td>
            @endforeach
        </tr>
    @empty
        <tr><td colspan="{{ count($cols) }}" style="padding:8mm;text-align:center;color:#56656B">—</td></tr>
    @endforelse
    </tbody>
    @if ($foot)
        <tfoot><tr>
            @foreach ($foot as $j => $v)
                <td style="padding:2.4mm 2mm;border-top:0.5mm solid #14242B;background:#F1F5F7;font-weight:bold;text-align:{{ $side($cols[$j][1]) }};white-space:nowrap;{{ $ink[$footTones[$j] ?? ''] ?? '' }}">{{ \App\Support\Export\Pdf::ltr($v) }}</td>
            @endforeach
        </tr></tfoot>
    @endif
</table>
@if (! empty($summary))
    {{-- totals by currency --}}
    <div style="margin-top:5mm;font-size:10pt;font-weight:bold;color:#0E4A5C">{{ $summary['title'] }}</div>
    <table width="{{ $summary['width'] ?? 60 }}%" style="border-collapse:collapse;font-size:9pt;margin-top:1.5mm">
        <thead><tr>@foreach ($summary['cols'] as $k => $c)<th style="background:{{ $k === 1 ? '#15803D' : ($k === 2 ? '#DC2626' : '#0E4A5C') }};color:#fff;padding:2mm;text-align:{{ $side($k ? 'r' : 'l') }}">{{ $c }}</th>@endforeach</tr></thead>
        <tbody>
        @foreach ($summary['rows'] as $r)
            <tr>@foreach ($r as $k => $v)<td style="padding:1.8mm 2mm;border-bottom:0.2mm solid #DCE4E8;white-space:nowrap;font-weight:bold;text-align:{{ $side($k ? 'r' : 'l') }};{{ $k === 1 ? 'color:#15803D;' : ($k === 2 ? 'color:#DC2626;' : ($k === 3 ? (preg_match('/^[-−]/u', (string) $v) ? 'color:#DC2626;' : 'color:#15803D;') : '')) }}">{{ \App\Support\Export\Pdf::ltr($k === 3 ? preg_replace('/^[-−]/u', '', (string) $v) : $v) }}</td>@endforeach</tr>
        @endforeach
        </tbody>
    </table>
@endif
{{-- signatures --}}
<table width="100%" style="margin-top:16mm;font-size:8.5pt;color:#14242B"><tr>
    @foreach ([__('Prepared by').(auth()->user() ? ' · '.auth()->user()->name : ''), __('Checked by'), __('Approved by')] as $who)
        <td width="26%" style="text-align:center;border-top:0.3mm solid #14242B;padding-top:1.5mm">{{ $who }}</td>
        @if (! $loop->last)<td width="11%"></td>@endif
    @endforeach
</tr></table>
</body></html>