<div class="space-y-4">
    <x-slot:actions>
        @if ($canManage)<a href="{{ route('admin.clients.create') }}" wire:navigate class="btn-brand btn-sm h-10">{!! icon('plus', 'w-4 h-4') !!} {{ __('New client') }}</a>@endif
    </x-slot:actions>

    <div class="flex gap-1.5 overflow-x-auto pb-1">
        @foreach (['' => __('All'), 'active' => __('Active'), 'trial' => __('Trial'), 'ends_soon' => __('Ends soon'), 'expired' => __('Expired'), 'suspended' => __('Suspended')] as $k => $l)
            <button type="button" wire:click="$set('state', '{{ $k }}')" class="chip h-9 px-3.5 text-[13px] whitespace-nowrap {{ $state === $k ? 'bg-brand text-white' : 'bg-white border border-line text-ink' }}">
                {{ $l }} <span class="num opacity-70">{{ $k === '' ? $total : ($counts[$k] ?? 0) }}</span>
            </button>
        @endforeach
    </div>

    <div class="card">
        <div class="flex flex-wrap gap-2 p-3 border-b border-divider">
            <label class="relative flex-1 min-w-[220px]">
                <span class="absolute inset-y-0 start-3 flex items-center text-muted">{!! icon('search', 'w-4 h-4') !!}</span>
                <input wire:model.live.debounce.300ms="q" class="input ps-9 h-10" placeholder="{{ __('Name, address, owner or phone') }}">
            </label>
            <select wire:model.live="seller" class="select h-10 w-auto"><option value="">{{ __('Every reseller') }}</option>@foreach ($sellers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
        </div>
        <div class="overflow-x-auto">
            <table class="t">
                <thead><tr>
                    <th class="text-start">{{ __('Client') }}</th><th class="text-start">{{ __('Owner') }}</th><th class="text-start">{{ __('Plan') }}</th>
                    <th class="text-start">{{ __('Status') }}</th><th class="text-start">{{ __('Until') }}</th><th class="text-start">{{ __('Reseller') }}</th><th class="text-start">{{ __('Since') }}</th>
                </tr></thead>
                <tbody>
                @forelse ($tenants as $t)
                    <tr class="cursor-pointer hover:bg-[#F8FAFB]" onclick="Livewire.navigate('{{ route('admin.clients.show', $t) }}')">
                        <td><div class="flex items-center gap-2.5"><x-company-badge :name="$t->name" size="w-9 h-9" text="text-sm" />
                            <span class="min-w-0"><span class="block font-bold">{{ $t->name }}</span><span class="block text-[12px] text-muted num" dir="ltr">{{ $t->domains->first()?->domain }}</span></span></div></td>
                        <td><span class="block">{{ $t->owner_name ?? '—' }}</span><span class="block text-[12px] text-muted num" dir="ltr">{{ $t->owner_phone }}</span></td>
                        <td>{{ $t->subscription?->plan?->name ?? '—' }}</td>
                        <td><x-admin.state :state="$t->state()" /></td>
                        <td class="num" dir="ltr">{{ $t->subscription?->until()?->format('Y-m-d') ?? '—' }}</td>
                        <td>{{ $t->seller?->name ?? '—' }}</td>
                        <td class="num text-muted" dir="ltr">{{ $t->created_at?->format('Y-m-d') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-10">{{ __('No client found.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
