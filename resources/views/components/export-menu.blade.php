@props(['pdf' => null, 'excel' => null, 'print' => true])
{{-- Print, PDF and Excel buttons, the same on every report. --}}
<div {{ $attributes->merge(['class' => 'inline-flex rounded-[11px] border border-line bg-white overflow-hidden divide-x divide-line rtl:divide-x-reverse print:hidden']) }} role="group" aria-label="{{ __('Export') }}">
    {{-- Print opens the paper (the PDF view) with the printer dialog; a page without a paper prints itself --}}
    @if ($print && $pdf)<a href="{{ $pdf.(str_contains($pdf, '?') ? '&' : '?').'print=1' }}" target="_blank" rel="noopener" class="h-10 px-3 flex items-center gap-1.5 text-[13px] font-bold hover:bg-chip" title="{{ __('Print') }}">{!! icon('print', 'w-4 h-4') !!}<span class="hidden sm:inline">{{ __('Print') }}</span></a>
    @elseif ($print)<button type="button" data-print class="h-10 px-3 flex items-center gap-1.5 text-[13px] font-bold hover:bg-chip" title="{{ __('Print') }}">{!! icon('print', 'w-4 h-4') !!}<span class="hidden sm:inline">{{ __('Print') }}</span></button>@endif
    @if ($pdf)<a href="{{ $pdf }}" target="_blank" rel="noopener" class="h-10 px-3 flex items-center gap-1.5 text-[13px] font-bold text-debit hover:bg-debit-soft" title="PDF">{!! icon('file', 'w-4 h-4') !!}<span>PDF</span></a>@endif
    @if ($excel)<a href="{{ $excel }}" class="h-10 px-3 flex items-center gap-1.5 text-[13px] font-bold text-credit hover:bg-credit-soft" title="Excel">{!! icon('file', 'w-4 h-4') !!}<span>Excel</span></a>@endif
</div>
