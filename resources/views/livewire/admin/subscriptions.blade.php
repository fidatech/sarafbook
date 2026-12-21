<div class="space-y-4">
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
        <x-admin.stat :label="__('Paying clients bring a year')" :value="'$'.money($yearly, 0)" icon="trend" tone="credit" />
        @foreach ($plans->take(3) as $p)
            <x-admin.stat :label="$p->name" :value="number_format($byPlan[$p->id] ?? 0)" icon="receipt" :foot="'$'.money($p->price, 0).' / '.e(__('per.'.$p->period))" />
        @endforeach
    </div>
    <div class="card">
        <div class="flex flex-wrap gap-2 p-3 border-b border-divider">
            <select wire:model.live="plan" class="select h-10 w-auto"><option value="">{{ __('Every plan') }}</option>@foreach ($plans as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
        </div>
        <div class="overflow-x-auto"><table class="t">
            <thead><tr><th>{{ __('Client') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Price') }}</th><th>{{ __('Status') }}</th><th>{{ __('Started') }}</th><th>{{ __('Until') }}</th><th>{{ __('Paid in all') }}</th><th>{{ __('Last payment') }}</th></tr></thead>
            <tbody>
            @forelse ($rows as $t)
                @php $s = $t->subscription; $pd = $paid[$t->id] ?? null; @endphp
                <tr class="cursor-pointer hover:bg-[#F8FAFB]" onclick="Livewire.navigate('{{ route('admin.clients.show', ['tenant' => $t, 'tab' => 'billing']) }}')">
                    <td class="font-bold">{{ $t->name }}</td>
                    <td>{{ $s?->plan?->name ?? '—' }}</td>
                    <td class="num">{{ $s?->plan ? '$'.money($s->plan->price, 0).' / '.__('per.'.$s->plan->period) : '—' }}</td>
                    <td><x-admin.state :state="$t->state()" /></td>
                    <td class="num" dir="ltr">{{ $s?->starts_at?->format('Y-m-d') ?? '—' }}</td>
                    <td class="num font-semibold" dir="ltr">{{ $s?->until()?->format('Y-m-d') ?? '—' }}</td>
                    <td class="num font-bold text-credit">{{ $pd ? '$'.money($pd->total, 0) : '—' }}</td>
                    <td class="num" dir="ltr">{{ $pd?->last ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-10">—</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
</div>
