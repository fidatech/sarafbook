@php $kb = fn ($b) => $b >= 1073741824 ? number_format($b / 1073741824, 1).' GB' : ($b >= 1048576 ? number_format($b / 1048576, 1).' MB' : number_format($b / 1024, 0).' KB'); @endphp
<div class="space-y-4">
    <x-slot:actions>
        <button type="button" wire:click="backupAll" wire:loading.attr="disabled" wire:confirm="{{ __('Back up every client now? It can take a few minutes.') }}" class="btn-brand btn-sm h-10">
            {!! icon('upload', 'w-4 h-4') !!} <span wire:loading.remove wire:target="backupAll">{{ __('Back up all now') }}</span><span wire:loading wire:target="backupAll">{{ __('Working…') }}</span></button>
    </x-slot:actions>
    <div class="grid grid-cols-2 xl:grid-cols-3 gap-3">
        <x-admin.stat :label="__('Space used by backups')" :value="$kb($total)" icon="upload" />
        <x-admin.stat :label="__('Free space on the server')" :value="$free ? $kb($free) : '—'" icon="check" tone="credit" />
        <x-admin.stat :label="__('Nightly copies kept')" :value="$keep" icon="clock" tone="accent" :foot="e(__('Every night at 02:15, one copy of each client.'))" />
    </div>
    <section class="card">
        <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('Each client') }}</div>
        <div class="overflow-x-auto"><table class="t">
            <thead><tr><th>{{ __('Client') }}</th><th>{{ __('Last backup') }}</th><th>{{ __('Copies') }}</th><th>{{ __('Size') }}</th><th></th></tr></thead>
            <tbody>
            @foreach ($tenants as $t)
                @php $l = $last[$t->id] ?? null; @endphp
                <tr>
                    <td class="font-bold">{{ $t->name }}</td>
                    <td class="num {{ ! $l || \Illuminate\Support\Carbon::parse($l->last)->lt(now()->subDays(2)) ? 'text-debit font-bold' : '' }}" dir="ltr">{{ $l->last ?? __('never') }}</td>
                    <td class="num">{{ $l->n ?? 0 }}</td><td class="num">{{ $l ? $kb($l->size) : '—' }}</td>
                    <td class="text-end whitespace-nowrap">
                        <button type="button" wire:click="$set('tenant', '{{ $t->id }}')" class="btn-ghost btn-sm">{{ __('Copies') }}</button>
                        <button type="button" wire:click="backup('{{ $t->id }}')" wire:loading.attr="disabled" class="btn-ghost btn-sm">{!! icon('upload', 'w-4 h-4') !!} {{ __('Now') }}</button>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    </section>
    <section class="card">
        <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-divider flex-wrap">
            <span class="font-extrabold">{{ __('Copies') }}</span>
            <select wire:model.live="tenant" class="select h-9 w-auto"><option value="">{{ __('Every client') }}</option>@foreach ($tenants as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>
        </div>
        <div class="overflow-x-auto"><table class="t">
            <thead><tr><th>{{ __('Client') }}</th><th>{{ __('Made') }}</th><th>{{ __('Kind') }}</th><th>{{ __('Size') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($rows as $b)
                <tr>
                    <td>{{ $b->tenant?->name }}</td>
                    <td class="num" dir="ltr">{{ $b->created_at?->format('Y-m-d H:i') }}</td>
                    <td>{{ __('backup.'.$b->kind) }}</td>
                    <td class="num">{{ $kb($b->size) }}</td>
                    <td class="text-end whitespace-nowrap">
                        <a href="{{ route('admin.backups.download', $b) }}" class="btn-ghost btn-sm">{!! icon('file', 'w-4 h-4') !!} {{ __('Download') }}</a>
                        <button type="button" wire:click="$set('restoring', {{ $b->id }})" class="btn-ghost btn-sm text-debit">{!! icon('undo', 'w-4 h-4') !!} {{ __('Restore') }}</button>
                        <button type="button" wire:click="remove({{ $b->id }})" wire:confirm="{{ __('Delete this copy?') }}" class="btn-ghost btn-sm">{!! icon('trash', 'w-4 h-4') !!}</button>
                    </td>
                </tr>
                @if ($restoring === $b->id)
                    <tr><td colspan="5" class="bg-debit-soft">
                        <form wire:submit="restore" class="flex flex-wrap items-end gap-2">
                            <div class="flex-1 min-w-[240px]"><label class="field-label text-debit-ink">{{ __('This replaces all of :name\'s data with this copy. A copy of the data as it is now is made first. Type :id to confirm.', ['name' => $b->tenant?->name, 'id' => $b->tenant_id]) }}</label>
                                <input wire:model="confirm" class="input h-10 num" dir="ltr">@error('confirm')<p class="error">{{ $message }}</p>@enderror</div>
                            <button class="btn-debit btn-sm h-10" wire:loading.attr="disabled">{{ __('Restore') }}</button>
                            <button type="button" wire:click="$set('restoring', null)" class="btn-ghost btn-sm h-10">{{ __('Cancel') }}</button>
                        </form>
                    </td></tr>
                @endif
            @empty
                <tr><td colspan="5" class="text-center text-muted py-8">{{ __('No backup yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
</div>
