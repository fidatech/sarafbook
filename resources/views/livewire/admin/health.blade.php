<div class="space-y-4">
    <x-slot:actions>
        <button type="button" wire:click="clearCache" wire:loading.attr="disabled" class="btn-ghost btn-sm h-10">{!! icon('undo', 'w-4 h-4') !!} {{ __('Rebuild caches') }}</button>
        <button type="button" wire:click="migrate" wire:loading.attr="disabled" class="btn-brand btn-sm h-10">{!! icon('check', 'w-4 h-4') !!} {{ __('Update client databases') }}</button>
    </x-slot:actions>
    <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-3">
        @foreach ($checks as [$label, $value, $ok])
            <div class="card p-4 flex items-center gap-3">
                <x-tone-icon :icon="$ok ? 'check' : 'x'" :tone="$ok ? 'credit' : 'debit'" size="w-10 h-10" />
                <div class="min-w-0"><div class="text-[12.5px] text-muted font-semibold">{{ $label }}</div><div class="font-extrabold truncate num">{{ $value }}</div></div>
            </div>
        @endforeach
    </div>
    @if ($output)<pre class="card p-4 text-[12px] overflow-x-auto whitespace-pre-wrap" dir="ltr">{{ $output }}</pre>@endif
    <section class="card">
        <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('Client databases') }} @if ($pendingTotal)<span class="chip bg-accent-soft text-accent-ink">{{ __(':n updates waiting', ['n' => $pendingTotal]) }}</span>@endif</div>
        <div class="overflow-x-auto"><table class="t">
            <thead><tr><th>{{ __('Client') }}</th><th>{{ __('Database') }}</th><th>{{ __('Updates waiting') }}</th><th>{{ __('Size') }}</th></tr></thead>
            <tbody>
            @foreach ($clients as $c)
                <tr>
                    <td class="font-bold">{{ $c['t']->name }}</td>
                    <td>@if ($c['ok'])<span class="chip bg-credit-soft text-credit-ink">{{ __('Working') }}</span>@else<span class="chip bg-debit-soft text-debit-ink" title="{{ $c['error'] }}">{{ __('Cannot open') }}</span>@endif</td>
                    <td class="num {{ $c['pending'] ? 'text-accent-ink font-bold' : '' }}">{{ $c['pending'] ?? '—' }}</td>
                    <td class="num">{{ $c['size'] ? number_format($c['size'] / 1048576, 1).' MB' : '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    </section>
    <section class="card">
        <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('Last errors') }}</div>
        @forelse ($errors as $e)
            <div class="px-4 py-2.5 border-b border-divider last:border-b-0 text-[12.5px]" dir="ltr"><span class="num text-muted">{{ $e['at'] }}</span> <span class="text-debit-ink">{{ $e['msg'] }}</span></div>
        @empty
            <div class="px-4 py-6 text-center text-muted text-[13px]">{{ __('No error lately.') }}</div>
        @endforelse
    </section>
</div>
