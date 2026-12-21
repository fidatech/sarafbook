@php
    $path = ['overview' => '', 'accounts' => 'accounts', 'cash' => 'reports/cash', 'transactions' => 'journal', 'exchanges' => 'exchanges', 'hawalas' => 'hawalas', 'expenses' => 'expenses', 'users' => 'settings/users', 'activity' => 'settings/activity'][$section] ?? '';
    $codes = $data['codes'] ?? [];
    $m = fn ($v, $d = 2) => money($v, $d);
    $side = fn ($v) => (float) $v > 0 ? 'text-credit' : ((float) $v < 0 ? 'text-debit' : 'text-muted');
    $types = ['customer' => 'bg-brand-soft text-brand', 'saraf' => 'bg-[#FBF1DD] text-accent-ink', 'bank' => 'bg-[#DBEAFE] text-[#1D4ED8]', 'expense' => 'bg-debit-soft text-debit-ink', 'income' => 'bg-credit-soft text-credit-ink'];
@endphp
<div class="space-y-3">
    <x-slot:actions>
        <a href="{{ route('admin.clients.show', $tenant) }}" wire:navigate class="btn-ghost btn-sm h-10">{!! icon('building', 'w-4 h-4') !!} {{ __('Client page') }}</a>
    </x-slot:actions>

    <div class="pv" wire:loading.class="pv-busy">
        {{-- the window bar --}}
        <div class="pv-chrome">
            <span class="pv-dots" aria-hidden="true"><i></i><i></i><i></i></span>
            <span class="pv-url" dir="ltr">{!! icon('lock', 'w-3.5 h-3.5') !!}<span class="truncate">https://{{ $domain }}/{{ $path }}</span></span>
            <span class="pv-lock">{!! icon('eye', 'w-3.5 h-3.5') !!} {{ __('View only') }}</span>
        </div>

        {{-- the Sarafi's own top bar --}}
        <div class="pv-head">
            <x-company-badge :name="$tenant->name" size="w-11 h-11" text="text-lg" />
            <div class="flex-1 min-w-0">
                <div class="font-extrabold text-[16.5px] truncate">{{ $tenant->name }}</div>
                <div class="text-[12px] text-white/75 flex flex-wrap gap-x-3"><span class="num" dir="ltr">{{ $domain }}</span>@if ($tenant->owner_name)<span>{{ $tenant->owner_name }}</span>@endif</div>
            </div>
            <span class="chip bg-white/15 text-white max-sm:hidden">{{ __('Nothing can be changed from here') }}</span>
        </div>

        <div class="pv-body">
            <nav class="pv-nav" aria-label="{{ __('Pages of the Sarafi') }}">
                @foreach ($sections as $group => $items)
                    <div class="pv-group">{{ __($group) }}</div>
                    @foreach ($items as $key => [$text, $icon])
                        <a href="{{ route('admin.clients.preview', ['tenant' => $tenant, 'section' => $key === 'overview' ? null : $key]) }}" wire:navigate class="{{ $key === $section ? 'active' : '' }}" @if ($key === $section) aria-current="page" @endif>{!! icon($icon, 'w-[17px] h-[17px]') !!} <span>{{ __($text) }}</span></a>
                    @endforeach
                @endforeach
            </nav>

            <div class="pv-main">
                <div class="flex flex-wrap items-end gap-2.5 mb-3">
                    <h2 class="font-extrabold text-[17px] me-auto">{{ __($label) }}
                        @isset($data['total'])<span class="num text-muted text-[13px] font-semibold">({{ number_format($data['total']) }})</span>@endisset</h2>
                    @if ($filters)<div class="w-full sm:w-[280px]"><x-date-range from="from" to="to" /></div>@endif
                    @if ($search)
                        <label class="relative w-full sm:w-[240px]"><span class="sr-only">{{ __('Search') }}</span>
                            <input type="search" wire:model.live.debounce.400ms="q" class="input ps-10" placeholder="{{ __('Search') }}">
                            <span class="absolute inset-y-0 start-3 flex items-center text-muted pointer-events-none">{!! icon('search', 'w-[18px] h-[18px]') !!}</span></label>
                    @endif
                </div>

                @if ($error)
                    <div class="card p-5 text-debit-ink bg-debit-soft border-debit/30" role="alert"><b>{{ __('This client\'s data could not be read.') }}</b><div class="text-[12.5px] mt-1 num" dir="ltr">{{ $error }}</div></div>
                @elseif ($section === 'overview')
                    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-2.5">
                        @foreach (['accounts' => __('Accounts'), 'transactions' => __('Transactions'), 'today' => __('Today'), 'pending' => __('Pending hawalas'), 'deleted' => __('Deleted entries'), 'users' => __('Users')] as $k => $t)
                            <div class="card p-3"><div class="text-[11.5px] text-muted">{{ $t }}</div><div class="num font-extrabold text-[20px] mt-0.5">{{ number_format($data['counts'][$k]) }}</div></div>
                        @endforeach
                    </div>
                    <div class="grid lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)] gap-3 mt-3">
                        <div class="card overflow-hidden">
                            <div class="px-4 py-2.5 border-b border-divider font-extrabold text-[14px]">{{ __('Balances by currency') }}</div>
                            <div class="overflow-x-auto"><table class="t">
                                <thead><tr><th>{{ __('Currency') }}</th><th class="text-end">{{ __('We owe') }}</th><th class="text-end">{{ __('Owed to us') }}</th><th class="text-end">{{ __('Cash') }}</th></tr></thead>
                                <tbody>
                                    @forelse ($data['positions'] as $p)
                                        <tr><td class="num font-bold">{{ $p['code'] }}</td><td class="text-end num font-bold text-credit">{{ $m($p['owe'], 0) }}</td><td class="text-end num font-bold text-debit">{{ $m($p['owed'], 0) }}</td><td class="text-end num font-extrabold">{{ $m($p['cash'], 0) }}</td></tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-muted py-8">{{ __('Nothing has been entered yet.') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table></div>
                        </div>
                        <div class="card p-4">
                            <div class="font-extrabold text-[14px]">{{ __('Entries in the last 14 days') }}</div>
                            @php $max = max(1, ...array_column($data['chart'], 'n')); @endphp
                            <div class="flex items-end gap-1 h-[120px] mt-3" role="img" aria-label="{{ __('Entries in the last 14 days') }}">
                                @foreach ($data['chart'] as $c)
                                    <div class="flex-1 rounded-t-[4px] {{ $c['n'] ? 'bg-brand' : 'bg-chip' }}" style="height: {{ max(3, round($c['n'] / $max * 100)) }}%" title="{{ $c['d'] }}: {{ $c['n'] }}"></div>
                                @endforeach
                            </div>
                            <div class="text-[12px] text-muted mt-3 space-y-0.5">
                                <div>{{ __('First entry') }}: <b class="num" dir="ltr">{{ $data['first'] ? substr($data['first'], 0, 10) : '—' }}</b></div>
                                <div>{{ __('Last entry saved') }}: <b class="num" dir="ltr">{{ $data['last'] ? substr($data['last'], 0, 16) : '—' }}</b></div>
                            </div>
                        </div>
                    </div>
                    <div class="card overflow-hidden mt-3">
                        <div class="px-4 py-2.5 border-b border-divider font-extrabold text-[14px]">{{ __('Latest entries') }}</div>
                        @include('livewire.admin.preview-lines', ['rows' => $data['recent']])
                    </div>
                @elseif ($section === 'accounts')
                    <div class="card overflow-hidden"><div class="overflow-x-auto"><table class="t">
                        <thead><tr><th>{{ __('No.') }}</th><th>{{ __('Account') }}</th><th>{{ __('Type') }}</th><th>{{ __('Phone') }}</th>@foreach ($data['columns'] as $code)<th class="text-end num">{{ $code }}</th>@endforeach</tr></thead>
                        <tbody>
                            @forelse ($data['rows'] as $r)
                                <tr class="{{ $r['is_active'] ? '' : 'opacity-55' }}"><td class="num font-bold text-muted">{{ $r['number'] }}</td><td class="font-bold">{{ $r['name'] }}</td>
                                    <td><span class="chip {{ $types[$r['type']] ?? 'bg-chip text-ink' }}">{{ __('account.'.$r['type']) }}</span></td><td class="num text-muted" dir="ltr">{{ $r['phone'] }}</td>
                                    @foreach ($data['columns'] as $cid => $code)<td class="text-end num font-bold {{ isset($r['balances'][$cid]) ? $side($r['balances'][$cid]) : 'text-muted' }}">{{ isset($r['balances'][$cid]) ? $m(ltrim($r['balances'][$cid], '-'), 0) : '-' }}</td>@endforeach</tr>
                            @empty
                                <tr><td colspan="{{ 4 + count($data['columns']) }}" class="text-center text-muted py-10">{{ __('No account found.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table></div></div>
                    <p class="text-[12px] text-muted mt-2">{{ __('Green: we owe the account. Red: the account owes us.') }}</p>
                @elseif ($section === 'cash')
                    <div class="card overflow-hidden"><div class="overflow-x-auto"><table class="t">
                        <thead><tr><th>{{ __('Account') }}</th><th>{{ __('Type') }}</th><th>{{ __('Currency') }}</th><th class="text-end">{{ __('Balance') }}</th><th class="text-end">{{ __('Entries') }}</th></tr></thead>
                        <tbody>
                            @forelse ($data['rows'] as $r)
                                <tr><td class="font-bold">{{ $r['name'] }}</td><td>{{ __('account.'.$r['type']) }}</td><td class="num font-bold">{{ $r['code'] }}</td><td class="text-end num font-extrabold {{ (float) $r['v'] < 0 ? 'text-debit' : '' }}">{{ $m($r['v']) }}</td><td class="text-end num text-muted">{{ number_format($r['n']) }}</td></tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-10">{{ __('Nothing has been entered yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table></div></div>
                @elseif (in_array($section, ['transactions', 'expenses'], true))
                    <div class="card overflow-hidden">@include('livewire.admin.preview-lines', ['rows' => $data['rows']])</div>
                @elseif ($section === 'exchanges')
                    <div class="card overflow-hidden"><div class="overflow-x-auto"><table class="t min-w-[720px]">
                        <thead><tr><th>{{ __('No.') }}</th><th>{{ __('Date') }}</th><th>{{ __('Account') }}</th><th class="text-end">{{ __('Bought') }}</th><th class="text-end">{{ __('Sold') }}</th><th class="text-end">{{ __('Rate') }}</th><th class="text-end">{{ __('Profit') }} USD</th><th>{{ __('User') }}</th></tr></thead>
                        <tbody>
                            @forelse ($data['rows'] as $r)
                                <tr class="{{ $r['status'] === 'posted' ? '' : 'opacity-50 line-through' }}"><td class="num font-bold text-muted">{{ $r['number'] }}</td><td class="num whitespace-nowrap" dir="ltr">{{ cal_date($r['posted_at']) }}</td><td class="font-bold">{{ $r['account'] ?? __('Walk-in') }}</td>
                                    <td class="text-end num font-bold text-credit whitespace-nowrap" dir="ltr">{{ $m($r['buy_amount']) }} {{ $codes[$r['buy_currency_id']] ?? '' }}</td>
                                    <td class="text-end num font-bold text-debit whitespace-nowrap" dir="ltr">{{ $m($r['sell_amount']) }} {{ $codes[$r['sell_currency_id']] ?? '' }}</td>
                                    <td class="text-end num">{{ $r['rate'] !== null ? rtrim(rtrim(number_format((float) $r['rate'], 6), '0'), '.') : '' }}</td>
                                    <td class="text-end num font-bold {{ $side($r['profit_usd'] ?? 0) }}">{{ $r['profit_usd'] !== null ? $m($r['profit_usd']) : '' }}</td><td class="text-muted text-[13px]">{{ $r['user'] }}</td></tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-muted py-10">{{ __('Nothing for these filters.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table></div></div>
                @elseif ($section === 'hawalas')
                    <div class="card overflow-hidden"><div class="overflow-x-auto"><table class="t min-w-[720px]">
                        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Hawala') }}</th><th>{{ __('Saraf') }}</th><th>{{ __('Sender') }} → {{ __('Receiver') }}</th><th class="text-end">{{ __('Amount') }}</th><th class="text-end">{{ __('Commission') }}</th><th>{{ __('Status') }}</th></tr></thead>
                        <tbody>
                            @forelse ($data['rows'] as $r)
                                <tr><td class="num whitespace-nowrap" dir="ltr">{{ cal_date($r['posted_at']) }}</td>
                                    <td class="whitespace-nowrap"><span class="chip {{ $r['direction'] === 'out' ? 'bg-debit-soft text-debit-ink' : 'bg-credit-soft text-credit-ink' }}">{{ $r['direction'] === 'out' ? __('Outgoing') : __('Incoming') }}</span> <span class="num text-muted">{{ $r['number'] }}</span></td>
                                    <td class="font-bold">{{ $r['saraf'] }}</td><td class="text-[13px]">{{ $r['sender_name'] ?: '—' }} → {{ $r['receiver_name'] ?: '—' }}</td>
                                    <td class="text-end num font-bold whitespace-nowrap" dir="ltr">{{ $m($r['amount']) }} {{ $codes[$r['currency_id']] ?? '' }}</td>
                                    <td class="text-end num text-credit">{{ (float) $r['commission'] ? $m($r['commission']) : '' }}</td>
                                    <td><span class="chip {{ ['paid' => 'bg-credit-soft text-credit-ink', 'pending' => 'bg-[#FEF3C7] text-[#92400E]', 'cancelled' => 'bg-chip text-muted'][$r['status']] ?? 'bg-chip text-ink' }}">{{ __('hawala.'.$r['status']) }}</span></td></tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-10">{{ __('Nothing for these filters.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table></div></div>
                @elseif ($section === 'users')
                    <div class="card overflow-hidden"><div class="overflow-x-auto"><table class="t">
                        <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Role') }}</th><th>{{ __('Last seen') }}</th><th>{{ __('Status') }}</th></tr></thead>
                        <tbody>
                            @foreach ($data['rows'] as $r)
                                <tr><td class="font-bold">{{ $r['name'] }}</td><td class="num" dir="ltr">{{ $r['email'] }}</td><td>{{ $r['roles'] ?: '—' }}</td><td class="num text-muted" dir="ltr">{{ $r['last'] ? substr($r['last'], 0, 16) : '—' }}</td>
                                    <td><span class="chip {{ $r['active'] ? 'bg-credit-soft text-credit-ink' : 'bg-debit-soft text-debit-ink' }}">{{ $r['active'] ? __('Active') : __('Blocked') }}</span></td></tr>
                            @endforeach
                        </tbody>
                    </table></div></div>
                @elseif ($section === 'activity')
                    <div class="card overflow-hidden"><div class="overflow-x-auto"><table class="t min-w-[640px]">
                        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('User') }}</th><th>{{ __('Kind') }}</th><th>{{ __('What happened') }}</th></tr></thead>
                        <tbody>
                            @forelse ($data['rows'] as $r)
                                @php $p = $r['properties']; @endphp
                                <tr><td class="num whitespace-nowrap" dir="ltr">{{ substr($r['created_at'], 0, 16) }}</td><td class="font-bold whitespace-nowrap">{{ $r['user'] ?? __('System') }}</td><td><span class="chip bg-chip text-ink">{{ __('log.'.$r['log_name']) }}</span></td>
                                    <td>{{ __('log.'.$r['description']) }} @if (! empty($p['number']))<span class="num font-bold">#{{ $p['number'] }}</span>@endif @if (! empty($p['account']))· {{ $p['account'] }}@endif
                                        @if (! empty($p['amount']))<span class="num font-bold {{ ($p['side'] ?? '') === 'credit' ? 'text-credit' : 'text-debit' }}">{{ $m($p['amount']) }} {{ $p['currency'] ?? '' }}</span>@endif</td></tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-10">{{ __('Nothing for these filters.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table></div></div>
                @endif

                @if (($data['pages'] ?? 1) > 1)
                    <div class="flex items-center justify-end gap-2 mt-3">
                        <button type="button" wire:click="go({{ $data['page'] - 1 }})" @disabled($data['page'] <= 1) class="btn-ghost btn-sm">{{ __('Previous') }}</button>
                        <span class="num text-[13px] text-muted" dir="ltr">{{ $data['page'] }} / {{ $data['pages'] }}</span>
                        <button type="button" wire:click="go({{ $data['page'] + 1 }})" @disabled($data['page'] >= $data['pages']) class="btn-ghost btn-sm">{{ __('Next') }}</button>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
