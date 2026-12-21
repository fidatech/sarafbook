<div class="space-y-3">
    <x-slot:actions>
        @can('accounts.create')
            <a href="{{ route('accounts.create') }}" wire:navigate class="btn-brand h-10 hidden sm:inline-flex">{!! icon('plus') !!} {{ __('New account') }}</a>
            <a href="{{ route('accounts.create') }}" wire:navigate class="icon-btn w-10 h-10 sm:hidden bg-brand! text-white! border-brand!" aria-label="{{ __('New account') }}">{!! icon('plus') !!}</a>
        @endcan
    </x-slot:actions>

    <div class="flex flex-col sm:flex-row gap-2">
        <div class="relative flex-1">
            <input type="search" wire:model.live.debounce.350ms="q" class="input ps-10" placeholder="{{ __('Search by name, number or phone') }}" autofocus>
            <span class="absolute inset-y-0 start-3 flex items-center text-muted pointer-events-none">{!! icon('search', 'w-[18px] h-[18px]') !!}</span>
        </div>
        <div class="flex gap-2">
            <select wire:model.live="type" class="select flex-1 sm:w-40">
                <option value="">{{ __('All types') }}</option>
                @foreach ($types as $t)<option value="{{ $t }}">{{ __('account.'.$t) }}</option>@endforeach
            </select>
            <select wire:model.live="grade" class="select flex-1 sm:w-36">
                <option value="">{{ __('All grades') }}</option>
                @foreach ($grades as $g)<option value="{{ $g->id }}">{{ $g->code }} · {{ $g->{'name_'.app()->getLocale()} ?: $g->name_en }}</option>@endforeach
            </select>
        </div>
    </div>

    <div class="card overflow-hidden" wire:loading.class="opacity-60">
        @php
            $typeTone = ['customer' => 'bg-brand-soft text-brand', 'saraf' => 'bg-[#FBF1DD] text-accent-ink', 'bank' => 'bg-[#DBEAFE] text-[#1D4ED8]', 'expense' => 'bg-debit-soft text-debit-ink', 'income' => 'bg-credit-soft text-credit-ink', 'cash' => 'bg-brand text-white'];
            $value = function ($a, $cid) use ($balances) {
                $b = ($balances[$a->id] ?? collect())->firstWhere('currency_id', $cid);
                if (! $b) { return null; }
                $v = bcsub((string) $b->credit_total, (string) $b->debit_total, 4);

                return bccomp($v, '0', 4) === 0 ? null : ($a->isDebitNormal() ? bcmul($v, '-1', 4) : $v);
            };
        @endphp
        @if ($accounts->isEmpty())
            <div class="px-4 py-12 text-center">
                <x-tone-icon icon="users" tone="muted" class="mx-auto mb-3" size="w-12 h-12" />
                <div class="font-bold">{{ __('No account found.') }}</div>
                @if ($q)<div class="text-muted text-[13px] mt-1">{{ __('Try another name, number or phone.') }}</div>@endif
            </div>
        @else
            {{-- computers: a table with the balance of each currency in its own column --}}
            <div class="overflow-x-auto max-lg:hidden">
                <table class="t">
                    <thead><tr>
                        <th class="w-[84px]">{{ __('No.') }}</th><th>{{ __('Account') }}</th><th>{{ __('Type') }}</th><th>{{ __('Phone') }}</th>
                        @foreach ($columns as $c)<th class="text-end num">{{ $c->code }}</th>@endforeach
                        <th class="w-[130px] print:hidden"></th>
                    </tr></thead>
                    <tbody>
                        @foreach ($accounts as $a)
                            @php $locked = $a->is_system || in_array($a->system_key, [\App\Models\Account::CASH, \App\Models\Account::WALK_IN], true); @endphp
                            <tr wire:key="acc-{{ $a->id }}" class="hover:bg-[#F8FAFB]">
                                <td class="num font-bold text-muted">{{ $a->number }}</td>
                                <td><a href="{{ route('accounts.show', $a) }}" wire:navigate class="font-bold hover:text-brand">{{ $a->name }}</a>
                                    @if ($a->grade)<span class="chip bg-accent-soft text-accent-ink h-5 px-1.5 text-[11px] ms-1">{{ $a->grade->code }}</span>@endif</td>
                                <td><span class="chip whitespace-nowrap {{ $typeTone[$a->type] ?? 'bg-chip text-ink' }}">{{ __('account.'.$a->type) }}</span></td>
                                <td class="num text-muted whitespace-nowrap" dir="ltr">{{ $a->phone }}</td>
                                @foreach ($columns as $c)
                                    @php $v = $value($a, $c->id); @endphp
                                    <td class="text-end">@if ($v !== null)<x-amount :value="$v" :decimals="0" />@else<span class="text-muted">-</span>@endif</td>
                                @endforeach
                                <td class="print:hidden"><div class="flex justify-end gap-1 -my-1.5">
                                    <a href="{{ route('accounts.show', $a) }}" wire:navigate class="act-btn act-view" title="{{ __('Statement') }}" aria-label="{{ __('Statement') }} {{ $a->name }}">{!! icon('eye', 'w-4 h-4') !!}</a>
                                    @unless ($locked)
                                        @can('accounts.edit')<a href="{{ route('accounts.edit', $a) }}" wire:navigate class="act-btn act-edit" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }} {{ $a->name }}">{!! icon('edit', 'w-4 h-4') !!}</a>@endcan
                                        @if ($a->is_active)
                                            @can('accounts.delete')<button type="button" wire:click="delete({{ $a->id }})" wire:confirm="{{ __('Delete the account :name?', ['name' => $a->name]) }}" class="act-btn act-del" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }} {{ $a->name }}">{!! icon('trash', 'w-4 h-4') !!}</button>@endcan
                                        @else
                                            @can('accounts.edit')<button type="button" wire:click="reopen({{ $a->id }})" class="act-btn act-undo" title="{{ __('Open again') }}" aria-label="{{ __('Open again') }} {{ $a->name }}">{!! icon('undo', 'w-4 h-4') !!}</button>@endcan
                                        @endif
                                    @endunless
                                </div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{-- phones: one row per account --}}
            <div class="lg:hidden">
                @foreach ($accounts as $a)
                    @php $bal = $balances[$a->id] ?? collect(); @endphp
                    <a href="{{ route('accounts.show', $a) }}" wire:navigate class="row-link" wire:key="accm-{{ $a->id }}">
                        <span class="w-11 h-11 rounded-full {{ $a->is_system ? 'bg-brand text-white' : 'bg-chip text-brand' }} font-extrabold flex items-center justify-center text-[13px] num shrink-0">{{ $a->number }}</span>
                        <span class="flex-1 min-w-0">
                            <span class="flex items-center gap-1.5">
                                <span class="font-bold text-[14.5px] truncate">{{ $a->name }}</span>
                                @if ($a->grade)<span class="chip bg-accent-soft text-accent-ink h-5 px-1.5 text-[11px]">{{ $a->grade->code }}</span>@endif
                            </span>
                            <span class="block text-[12.5px] text-muted truncate">{{ __('account.'.$a->type) }}@if ($a->phone) · <span class="num">{{ $a->phone }}</span>@endif</span>
                        </span>
                        <span class="flex flex-col items-end gap-0.5 shrink-0 max-w-[48%]">
                            @foreach ($columns as $c)
                                @php $v = $value($a, $c->id); @endphp
                                @if ($v !== null && $loop->index < 4)<x-amount :value="$v" :currency="$c->code" class="text-[13.5px]" :decimals="0" />@endif
                            @endforeach
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <div class="flex items-center justify-between gap-3">
        <label class="flex items-center gap-2 text-[13px] text-muted"><input type="checkbox" wire:model.live="inactive" class="w-4 h-4 accent-brand"> {{ __('Show closed accounts') }}</label>
        {{ $accounts->onEachSide(1)->links('components.pager') }}
    </div>
</div>
