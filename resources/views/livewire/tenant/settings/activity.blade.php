@php $tone = ['created' => 'bg-credit-soft text-credit-ink', 'edited' => 'bg-[#FEF3C7] text-[#B45309]', 'voided' => 'bg-debit-soft text-debit-ink', 'restored' => 'bg-brand-soft text-brand']; @endphp
<div class="space-y-3 lg:space-y-4">
    <x-settings-tabs />
    <section class="card p-3 print:hidden" aria-label="{{ __('Filters') }}">
        <div class="grid grid-cols-2 lg:grid-cols-[290px_170px_200px_minmax(0,1fr)] gap-2.5 items-end">
            <div class="col-span-2 lg:col-span-1"><span class="field-label">{{ __('Dates') }}</span><x-date-range from="from" to="to" /></div>
            <label><span class="field-label">{{ __('Kind') }}</span>
                <select wire:model.live="log" class="select"><option value="">{{ __('Everything') }}</option>@foreach ($logs as $l)<option value="{{ $l }}">{{ __('log.'.$l) }}</option>@endforeach</select></label>
            <label><span class="field-label">{{ __('User') }}</span>
                <select wire:model.live="user" class="select"><option value="">{{ __('All users') }}</option>@foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></label>
            <label class="col-span-2 lg:col-span-1 relative"><span class="field-label">{{ __('Search') }}</span>
                <input type="search" wire:model.live.debounce.400ms="q" class="input ps-10" placeholder="{{ __('Account, number or amount') }}">
                <span class="absolute bottom-0 h-[40px] max-lg:h-[46px] start-3 flex items-center text-muted pointer-events-none">{!! icon('search', 'w-[18px] h-[18px]') !!}</span></label>
        </div>
    </section>

    <section class="card overflow-hidden" wire:loading.class="opacity-60">
        <div class="card-header py-3!"><div><h2 class="card-title">{{ __('Audit log') }} <span class="num text-muted text-[13px] font-semibold">({{ number_format($items->total()) }})</span></h2>
            <p class="card-subtitle">{{ __('Who did what and when. Nothing here can be changed or removed.') }}</p></div></div>
        @if ($items->isEmpty())
            <div class="px-4 py-12 text-center text-muted">—</div>
        @else
            <div class="overflow-x-auto">
                <table class="t min-w-[680px]">
                    <thead><tr><th class="w-[150px]">{{ __('Date') }}</th><th class="w-[160px]">{{ __('User') }}</th><th class="w-[120px]">{{ __('Kind') }}</th><th>{{ __('What happened') }}</th></tr></thead>
                    <tbody>
                        @foreach ($items as $a)
                            @php $p = $a->properties ?? collect(); @endphp
                            <tr wire:key="al-{{ $a->id }}" class="hover:bg-[#F8FAFB]">
                                <td class="num whitespace-nowrap" dir="ltr">{{ $a->created_at->cal() }} <span class="text-muted text-[12px]">{{ $a->created_at->format('H:i') }}</span></td>
                                <td class="font-bold whitespace-nowrap">{{ $a->causer?->name ?? __('System') }}</td>
                                <td><span class="chip whitespace-nowrap bg-chip text-ink">{{ __('log.'.$a->log_name) }}</span></td>
                                <td>
                                    <span class="chip whitespace-nowrap {{ $tone[$a->description] ?? 'bg-page text-ink border border-line' }}">{{ __('log.'.$a->description) }}</span>
                                    @if ($p->get('number'))<span class="num font-bold ms-1">#{{ $p->get('number') }}</span>@endif
                                    @if ($p->get('replaces'))<span class="text-muted text-[12.5px]">({{ __('was') }} #{{ $p->get('replaces') }})</span>@endif
                                    @if ($p->get('type'))<span class="text-muted">· {{ __('tx.'.$p->get('type')) }}</span>@endif
                                    @if ($p->get('account') ?? $p->get('name'))<span class="font-semibold">· {{ $p->get('account') ?? $p->get('name') }}</span>@endif
                                    @if ($p->get('amount'))<span class="num font-extrabold ms-1 {{ $p->get('side') === 'credit' ? 'text-credit' : 'text-debit' }}">{{ money($p->get('amount')) }} {{ $p->get('currency') }}</span>@endif
                                    @if ($p->get('rate'))<span class="num font-bold ms-1">{{ $p->get('rate') }}</span>@endif
                                    @if ($p->get('reason'))<span class="block text-[12px] text-muted">{{ __('Reason') }}: {{ $p->get('reason') }}</span>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
    <div class="flex justify-end print:hidden">{{ $items->onEachSide(1)->links('components.pager') }}</div>
</div>
