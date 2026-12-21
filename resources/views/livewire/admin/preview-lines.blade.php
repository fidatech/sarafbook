{{-- lines of the journal, as the control panel shows them: $rows from Peek, $codes and $m from the page --}}
<div class="overflow-x-auto"><table class="t min-w-[700px]">
    <thead><tr><th>{{ __('No.') }}</th><th>{{ __('Date') }}</th><th>{{ __('Account') }}</th><th>{{ __('Description') }}</th><th class="text-end text-credit!">{{ __('Credit') }}</th><th class="text-end text-debit!">{{ __('Debit') }}</th><th>{{ __('User') }}</th></tr></thead>
    <tbody>
        @forelse ($rows as $r)
            <tr><td class="num font-bold text-muted">{{ $r['number'] }}</td><td class="num whitespace-nowrap" dir="ltr">{{ cal_date($r['posted_at']) }}</td>
                <td><span class="font-bold">{{ $r['account'] }}</span> <span class="text-[11.5px] text-muted">{{ __('tx.'.$r['type']) }}</span></td>
                <td class="text-[13px] text-muted max-w-[260px] truncate">{{ $r['description'] }}</td>
                <td class="text-end num font-bold text-credit whitespace-nowrap" dir="ltr">{{ (float) $r['credit'] ? $m($r['credit']).' '.($codes[$r['currency_id']] ?? '') : '' }}</td>
                <td class="text-end num font-bold text-debit whitespace-nowrap" dir="ltr">{{ (float) $r['debit'] ? $m($r['debit']).' '.($codes[$r['currency_id']] ?? '') : '' }}</td>
                <td class="text-muted text-[13px]">{{ $r['user'] }}</td></tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-10">{{ __('Nothing for these filters.') }}</td></tr>
        @endforelse
    </tbody>
</table></div>
