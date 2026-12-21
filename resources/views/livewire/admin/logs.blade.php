<div class="card">
    <div class="flex flex-wrap gap-2 p-3 border-b border-divider">
        <label class="relative flex-1 min-w-[200px]"><span class="absolute inset-y-0 start-3 flex items-center text-muted">{!! icon('search', 'w-4 h-4') !!}</span><input wire:model.live.debounce.300ms="q" class="input ps-9 h-10" placeholder="{{ __('Search') }}"></label>
        <select wire:model.live="user" class="select h-10 w-auto"><option value="">{{ __('Every member of staff') }}</option>@foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
    </div>
    <div class="overflow-x-auto"><table class="t">
        <thead><tr><th>{{ __('When') }}</th><th>{{ __('Who') }}</th><th>{{ __('What') }}</th><th>{{ __('Client') }}</th><th>{{ __('Details') }}</th><th>IP</th></tr></thead>
        <tbody>
        @forelse ($rows as $l)
            <tr>
                <td class="num whitespace-nowrap" dir="ltr">{{ $l->created_at?->format('Y-m-d H:i') }}</td>
                <td>{{ $l->user?->name ?? '—' }}</td>
                <td class="font-semibold">{{ __('act.'.$l->action) }}</td>
                <td>@if ($l->tenant_id)<a href="{{ route('admin.clients.show', $l->tenant_id) }}" wire:navigate class="text-brand num">{{ $l->tenant_id }}</a>@else — @endif</td>
                <td class="text-[12.5px] text-muted max-w-[360px] truncate">{{ $l->description }}</td>
                <td class="num text-[12px] text-muted" dir="ltr">{{ $l->ip }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-10">—</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="p-3 border-t border-divider flex justify-end">{{ $rows->links('components.pager') }}</div>
</div>
