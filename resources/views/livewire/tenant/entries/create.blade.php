@php $counts = $today->countBy('type'); @endphp
<div class="space-y-4 lg:space-y-5">
    {{-- the four forms --}}
    @can('transactions.create')
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 lg:gap-3 print:hidden">
            @foreach ([['credit', 'arrow-up', __('Credit'), __('Customer gives money'), 'bg-credit hover:bg-[#126A33] shadow-[0_8px_18px_-8px_rgba(21,128,61,.7)]'],
                       ['debit', 'arrow-down', __('Debit'), __('Customer takes money'), 'bg-debit hover:bg-[#B91C1C] shadow-[0_8px_18px_-8px_rgba(220,38,38,.7)]'],
                       ['transfer', 'right-left', __('Transfer'), __('Account to account'), 'bg-brand hover:bg-[#0B3D4C] shadow-[0_8px_18px_-8px_rgba(14,74,92,.7)]'],
                       ['multi', 'plus', __('Multiple entries'), __('Many rows at once'), 'bg-[#B97A14] hover:bg-[#A06910] shadow-[0_8px_18px_-8px_rgba(185,122,20,.7)]']] as [$what, $ic, $label, $hint, $cls])
                <button type="button" x-data @click="$dispatch('{{ $what === 'multi' ? 'open-multi' : 'open-entry' }}', { kind: '{{ $what }}' })" class="tx-open {{ $cls }}" aria-haspopup="dialog">
                    <span class="w-10 h-10 rounded-[11px] bg-white/18 flex items-center justify-center shrink-0">{!! fa($ic) !!}</span>
                    <span class="min-w-0 text-start">
                        <span class="block font-extrabold text-[15px] leading-tight">{{ $label }}</span>
                        <span class="block text-[11.5px] text-white/80 truncate">{{ $hint }}</span>
                    </span>
                </button>
            @endforeach
        </section>
    @endcan

    @if ($last)
        <div class="card p-3.5 bg-credit-soft border-[#CFE3D6] flex flex-wrap items-center gap-x-4 gap-y-2 print:hidden">
            <span class="flex items-center gap-2 font-bold text-credit-ink">{!! icon('check') !!} {{ __('Saved as #:n.', ['n' => $last['number']]) }}</span>
            <a href="{{ route('accounts.show', ['account' => $last['account'], 'c' => $last['currency']]) }}" wire:navigate class="text-[13px] font-bold text-brand">{{ $last['name'] }} — {{ __('Open statement') }}</a>
            <span class="flex gap-2 ms-auto">
                <a href="{{ route('tx.slip', ['transaction' => $last['id'], 'print' => 1]) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm">{!! icon('print', 'w-4 h-4') !!} {{ __('Print slip') }}</a>
                <x-wa-button :tx="$last['id']" :has="(bool) ($last['wa'] ?? false)" label class="btn-soft btn-sm text-credit-ink!" />
            </span>
        </div>
    @endif

    {{-- today's transactions --}}
    <section class="card overflow-hidden">
        <div class="card-header flex-wrap gap-y-2">
            <div>
                <h2 class="card-title">{{ __('Today\'s transactions') }} <span class="num text-muted text-[13px] font-semibold">({{ $today->count() }})</span></h2>
                <p class="card-subtitle">{{ now()->translatedFormat('l') }} · {{ \App\Support\Cal::long(now()) }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ($counts as $type => $n)
                    <span class="chip bg-page text-ink border border-line">{{ __('tx.'.$type) }} <b class="num">{{ $n }}</b></span>
                @endforeach
                @can('accounts.view')<a href="{{ route('journal') }}" wire:navigate class="btn-ghost btn-sm ms-1">{!! fa('book') !!} {{ __('Journal') }}</a>@endcan
            </div>
        </div>

        @if ($today->isEmpty())
            <div class="px-4 py-14 text-center text-muted text-[14px]">{{ __('Nothing recorded today yet.') }}</div>
        @else
            <div class="overflow-x-auto max-lg:hidden">
                <table class="t">
                    <thead><tr>
                        <th class="w-[70px]">#</th><th class="w-[64px]">{{ __('Time') }}</th><th>{{ __('Account') }}</th><th>{{ __('Type') }}</th><th>{{ __('Description') }}</th>
                        <th class="text-end">{{ __('Credit') }}</th><th class="text-end">{{ __('Debit') }}</th><th>{{ __('User') }}</th><th class="w-[164px] print:hidden"></th>
                    </tr></thead>
                    <tbody>
                        @foreach ($today as $tx)
                            @php $s = $tx->summary(); $isCr = $s['side'] === 'credit'; $simple = in_array($tx->type, ['deposit', 'withdrawal'], true) && $tx->lines->count() === 2; @endphp
                            <tr wire:key="t-{{ $tx->id }}" class="hover:bg-[#F8FAFB]">
                                <td class="num text-muted">{{ $tx->number }}</td>
                                <td class="num" dir="ltr">{{ $tx->posted_at->format('H:i') }}</td>
                                <td class="font-bold">
                                    @if ($s['account'] && ! $s['account']->is_system)
                                        <a href="{{ route('accounts.show', $s['account']) }}" wire:navigate class="hover:text-brand">{{ $s['account']->name }}</a>
                                    @else
                                        {{ $s['account']?->name ?? '—' }}
                                    @endif
                                    @if ($s['other'])<span class="text-muted font-semibold"> → {{ $s['other']->name }}</span>@endif
                                </td>
                                <td><span class="chip whitespace-nowrap {{ $tx->type === 'deposit' ? 'bg-credit-soft text-credit-ink' : (in_array($tx->type, ['withdrawal', 'expense'], true) ? 'bg-debit-soft text-debit-ink' : 'bg-brand-soft text-brand') }}">{{ __('tx.'.$tx->type) }}</span></td>
                                <td class="text-muted max-w-[260px] truncate">{{ $tx->description }}</td>
                                @if ($s['pair'])
                                    <td class="text-end num font-extrabold text-credit">{{ money($s['pair']['in']) }} <span class="text-[11px]">{{ $s['pair']['in_currency'] }}</span></td>
                                    <td class="text-end num font-extrabold text-debit">{{ money($s['pair']['out']) }} <span class="text-[11px]">{{ $s['pair']['out_currency'] }}</span></td>
                                @else
                                    <td class="text-end num font-extrabold text-credit">@if ($isCr){{ money($s['amount']) }} <span class="text-[11px]">{{ $s['currency'] }}</span>@endif</td>
                                    <td class="text-end num font-extrabold text-debit">@if (! $isCr){{ money($s['amount']) }} <span class="text-[11px]">{{ $s['currency'] }}</span>@endif</td>
                                @endif
                                <td class="text-muted text-[12.5px] whitespace-nowrap">{{ $tx->creator?->name }}</td>
                                <td class="print:hidden">
                                    <div class="flex justify-end gap-1 -my-1.5">
                                        @if (\App\Support\WhatsApp::partyOf($tx))
                                            <x-wa-button :tx="$tx" :number="$tx->number" :has="(bool) \App\Support\WhatsApp::accountOf($tx)" class="act-btn hover:bg-credit-soft" />
                                        @endif
                                        <a href="{{ route('tx.slip', ['transaction' => $tx, 'print' => 1]) }}" target="_blank" rel="noopener" class="act-btn act-print" title="{{ __('Print slip') }}" aria-label="{{ __('Print slip') }} #{{ $tx->number }}">{!! icon('print', 'w-4 h-4') !!}</a>
                                        @can('transactions.edit')
                                            @if ($url = $tx->editUrl())<a href="{{ $url }}" wire:navigate class="act-btn act-edit" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }} #{{ $tx->number }}">{!! icon('edit', 'w-4 h-4') !!}</a>@endif
                                        @endcan
                                        @can('transactions.void')
                                            <button type="button" wire:click="void({{ $tx->id }})" wire:confirm="{{ __('Delete transaction #:n? Other users will be notified.', ['n' => $tx->number]) }}" class="act-btn act-del" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }} #{{ $tx->number }}">{!! icon('trash', 'w-4 h-4') !!}</button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="lg:hidden">
                @foreach ($today as $tx)
                    <div class="flex items-stretch" wire:key="m-{{ $tx->id }}">
                        <div class="flex-1 min-w-0"><x-tx-row :tx="$tx" /></div>
                        <div class="flex items-center pe-1.5 border-b border-divider">
                            <a href="{{ route('tx.slip', ['transaction' => $tx, 'print' => 1]) }}" target="_blank" rel="noopener" class="act-btn act-print" aria-label="{{ __('Print slip') }} #{{ $tx->number }}">{!! icon('print', 'w-4 h-4') !!}</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- the dialogs: always on the page, opened in the browser --}}
    @if (auth()->user()->can('transactions.create') || request()->has('edit'))
        <livewire:tenant.entries.form />
    @endif
    @can('transactions.create')
        <livewire:tenant.entries.multi />
    @endcan
</div>
