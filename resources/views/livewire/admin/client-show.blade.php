@php $methods = \App\Models\Central\Payment::METHODS; @endphp
<div class="space-y-4">
    <x-slot:actions>
        <a href="{{ route('admin.clients.preview', $tenant) }}" wire:navigate class="btn-soft btn-sm h-10" title="{{ __('Look inside this Sarafi without signing in; nothing can be changed') }}">{!! icon('eye', 'w-4 h-4') !!} {{ __('Preview') }}</a>
        @if ($can['enter'])
            <form method="POST" action="{{ route('admin.clients.enter', $tenant) }}" target="_blank">@csrf
                <button class="btn-ghost btn-sm h-10" title="{{ __('Opens their system as the owner, in a new tab') }}">{!! icon('lock', 'w-4 h-4') !!} {{ __('Open as owner') }}</button>
            </form>
        @endif
        <a href="{{ $tenant->url() }}" target="_blank" rel="noopener" class="btn-brand btn-sm h-10">{!! icon('link', 'w-4 h-4') !!} {{ __('Open') }}</a>
    </x-slot:actions>

    {{-- Header card --}}
    <div class="card p-4 lg:p-5 flex flex-wrap items-center gap-4">
        <x-company-badge :name="$tenant->name" size="w-14 h-14" text="text-2xl" />
        <div class="flex-1 min-w-[200px]">
            <div class="flex items-center gap-2 flex-wrap"><span class="font-extrabold text-[19px]">{{ $tenant->name }}</span><x-admin.state :state="$state" />
                @if ($tenant->review)<x-admin.state :state="$tenant->review" />@endif</div>
            <div class="text-[13px] text-muted mt-0.5 flex flex-wrap gap-x-3">
                <span class="num" dir="ltr">{{ $tenant->domains->first()?->domain }}</span>
                @if ($sub?->plan)<span>{{ $sub->plan->name }}</span>@endif
                <span>{{ __('Until') }} <b class="num" dir="ltr">{{ $sub?->until()?->format('Y-m-d') ?? '—' }}</b></span>
                @if ($tenant->seller)<span>{{ __('Reseller') }}: {{ $tenant->seller->name }}</span>@endif
            </div>
        </div>
        @if ($tenant->owner_phone ?? $tenant->phone)
            @php $wa = preg_replace('/\D+/', '', $tenant->owner_phone ?? $tenant->phone); @endphp
            <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="btn-soft btn-sm h-10">{!! icon('whatsapp', 'w-4 h-4') !!} WhatsApp</a>
        @endif
    </div>

    {{-- Tabs --}}
    <x-tab-strip :bar="false" :label="__('Sections')" role="tablist">
        @foreach (['overview' => __('Overview'), 'users' => __('Users'), 'billing' => __('Subscription and money'), 'system' => __('Domains, imports and backups'), 'support' => __('Support and log')] as $k => $l)
            @continue($k === 'billing' && ! $can['billing'])
            <button type="button" wire:click="$set('tab', '{{ $k }}')" class="tabs-link" role="tab" aria-selected="{{ $tab === $k ? 'true' : 'false' }}">{{ $l }}</button>
        @endforeach
    </x-tab-strip>

    @if ($tab === 'overview')
        <div class="grid lg:grid-cols-3 gap-4 items-start">
            <div class="lg:col-span-2 space-y-4">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    @foreach ([['users', __('Users'), 'users'], ['accounts', __('Accounts'), 'journal'], ['transactions', __('Transactions'), 'chart']] as [$k, $l, $i])
                        <div class="card p-3.5"><div class="text-[12px] text-muted font-semibold">{{ $l }}</div><div class="num font-extrabold text-[21px]">{{ $stats ? number_format($stats[$k]) : '—' }}</div></div>
                    @endforeach
                    <div class="card p-3.5"><div class="text-[12px] text-muted font-semibold">{{ __('Paid so far') }}</div><div class="num font-extrabold text-[21px] text-credit">${{ money($paidTotal, 0) }}</div></div>
                </div>
                <div class="card p-4 text-[13px] text-muted flex flex-wrap gap-x-6 gap-y-1">
                    <span>{{ __('Last transaction') }}: <b class="text-ink num" dir="ltr">{{ $stats['last'] ?? '—' }}</b></span>
                    <span>{{ __('Last seen') }}: <b class="text-ink num" dir="ltr">{{ $stats['seen'] ?? '—' }}</b></span>
                    <span>{{ __('Client since') }}: <b class="text-ink num" dir="ltr">{{ $tenant->created_at?->format('Y-m-d') }}</b></span>
                    @if ($tenant->signed_up_at)<span>{{ __('Signed up on the website') }}</span>@endif
                </div>
                @if ($stats)
                    <section class="card">
                        <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('Their users') }}</div>
                        @foreach ($stats['people'] as $p)
                            <div class="row-link">
                                <span class="w-9 h-9 rounded-full bg-brand-soft text-brand font-extrabold flex items-center justify-center shrink-0">{{ mb_substr($p->name, 0, 1) }}</span>
                                <span class="flex-1 min-w-0"><span class="block font-bold text-[13.5px] truncate">{{ $p->name }}</span><span class="block text-[12px] text-muted truncate" dir="ltr">{{ $p->email }}</span></span>
                                <span class="text-[12px] text-muted">{{ $p->last_seen_at ? \Illuminate\Support\Carbon::parse($p->last_seen_at)->diffForHumans() : __('never') }}</span>
                                @unless ($p->is_active)<span class="chip bg-chip text-muted">{{ __('Inactive') }}</span>@endunless
                            </div>
                        @endforeach
                    </section>
                @else
                    <div class="card p-4 text-[13px] text-debit">{{ __('Their database could not be opened.') }}</div>
                @endif
            </div>

            <div class="space-y-4">
                <form wire:submit="saveDetails" class="card p-4 space-y-3">
                    <div class="flex items-center justify-between"><span class="font-extrabold">{{ __('Details') }}</span>
                        @if ($can['manage'] && ! $editing)<button type="button" wire:click="$set('editing', true)" class="text-[13px] font-bold text-brand">{{ __('Edit') }}</button>@endif</div>
                    @if ($editing)
                        <div><label class="field-label">{{ __('Company name') }}</label><input wire:model="name" class="input h-10">@error('name')<p class="error">{{ $message }}</p>@enderror</div>
                        <div><label class="field-label">{{ __('Owner') }}</label><input wire:model="ownerName" class="input h-10"></div>
                        <div><label class="field-label">{{ __('Phone / WhatsApp') }}</label><input x-latin wire:model="ownerPhone" class="input h-10 num" dir="ltr"></div>
                        <div><label class="field-label">{{ __('Email') }}</label><input x-latin wire:model="ownerEmail" class="input h-10" dir="ltr">@error('ownerEmail')<p class="error">{{ $message }}</p>@enderror</div>
                        <div><label class="field-label">{{ __('Province') }}</label><input wire:model="province" class="input h-10"></div>
                        <div><label class="field-label">{{ __('Reseller') }}</label><select wire:model="sellerId" class="select h-10"><option value="">{{ __('Sold by us') }}</option>@foreach ($sellers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                        <div class="flex gap-2"><button class="btn-brand btn-sm">{{ __('Save') }}</button><button type="button" wire:click="$set('editing', false)" class="btn-ghost btn-sm">{{ __('Cancel') }}</button></div>
                    @else
                        <dl class="text-[13.5px] space-y-2">
                            @foreach ([[__('Owner'), $tenant->owner_name], [__('Phone'), $tenant->owner_phone ?? $tenant->phone, true], [__('Email'), $tenant->owner_email, true], [__('Province'), $tenant->province], [__('Reseller'), $tenant->seller?->name ?? __('Sold by us')]] as $row)
                                <div class="flex justify-between gap-3"><dt class="text-muted">{{ $row[0] }}</dt><dd class="font-semibold text-end {{ ($row[2] ?? false) ? 'num' : '' }}" @if ($row[2] ?? false) dir="ltr" @endif>{{ $row[1] ?: '—' }}</dd></div>
                            @endforeach
                        </dl>
                    @endif
                </form>

                <form wire:submit="saveNotes" class="card p-4 space-y-2">
                    <div class="font-extrabold">{{ __('Notes') }}</div>
                    <textarea wire:model="notes" rows="4" class="input py-2 h-auto" placeholder="{{ __('Only the staff see this.') }}"></textarea>
                    <button class="btn-ghost btn-sm">{{ __('Save notes') }}</button>
                </form>

                @if ($can['manage'])
                    <div class="card p-4 space-y-2.5">
                        <div class="font-extrabold">{{ __('Actions') }}</div>
                        @if ($tenant->review === 'new')
                            <button type="button" wire:click="setReview('contacted')" class="btn-soft btn-sm w-full">{!! icon('check', 'w-4 h-4') !!} {{ __('Mark sign-up as contacted') }}</button>
                        @endif
                        <button type="button" wire:click="toggleSuspend" wire:confirm="{{ $tenant->status === 'suspended' ? __('Let this client work again?') : __('Suspend this client? Its users will not be able to work.') }}"
                            class="btn-ghost btn-sm w-full {{ $tenant->status === 'suspended' ? 'text-credit' : 'text-debit' }}">{!! icon($tenant->status === 'suspended' ? 'check' : 'lock', 'w-4 h-4') !!} {{ $tenant->status === 'suspended' ? __('Activate') : __('Suspend') }}</button>
                        <a href="{{ route('admin.import', $tenant) }}" wire:navigate class="btn-ghost btn-sm w-full">{!! icon('upload', 'w-4 h-4') !!} {{ __('Import old system') }}</a>
                    </div>
                @endif
            </div>
        </div>
    @endif

    @if ($tab === 'users')
        <section class="card overflow-hidden">
            <div class="flex items-center justify-between px-4 py-3 border-b border-divider">
                <span class="font-extrabold">{{ __('Users of this client') }} <span class="num text-muted text-[13px] font-semibold">({{ count($people) }})</span></span>
                <span class="text-[12px] text-muted max-sm:hidden">{{ __('They sign in at') }} <span class="num" dir="ltr">{{ $tenant->domains->first()?->domain }}/login</span></span>
            </div>
            <div class="overflow-x-auto">
                <table class="t min-w-[640px]">
                    <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Role') }}</th><th>{{ __('Last seen') }}</th><th>{{ __('Status') }}</th><th class="w-[150px]"></th></tr></thead>
                    <tbody>
                        @forelse ($people as $p)
                            <tr wire:key="pu-{{ $p['id'] }}" class="hover:bg-[#F8FAFB]">
                                <td class="font-bold">{{ $p['name'] }}</td>
                                <td class="num" dir="ltr"><span class="select-all">{{ $p['email'] }}</span></td>
                                <td>{{ $p['roles'] ?: '—' }}</td>
                                <td class="num text-muted whitespace-nowrap" dir="ltr">{{ $p['seen'] ? substr($p['seen'], 0, 16) : '—' }}</td>
                                <td><span class="chip {{ $p['active'] ? 'bg-credit-soft text-credit-ink' : 'bg-debit-soft text-debit-ink' }}">{{ $p['active'] ? __('Active') : __('Blocked') }}</span></td>
                                <td class="text-end">@if ($can['manage'])<button type="button" wire:click="askPassword({{ $p['id'] }})" class="btn-soft btn-sm whitespace-nowrap">{!! icon('lock', 'w-4 h-4') !!} {{ __('Change password') }}</button>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-10">{{ __('No users could be read.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        @if ($can['manage'])
            <x-admin.modal show="showPassword" :title="__('Change password')">
                <form wire:submit="savePassword" class="space-y-4" x-data="{ make() { const a = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789', r = crypto.getRandomValues(new Uint32Array(12)); $wire.newPassword = Array.from(r, (n) => a[n % a.length]).join(''); } }">
                    <p class="text-[13.5px]">{{ __('For') }}: <b dir="ltr">{{ $passwordUser }}</b></p>
                    <div>
                        <label class="field-label" for="new-password">{{ __('New password') }}</label>
                        <div class="flex gap-2">
                            <input id="new-password" x-latin wire:model="newPassword" type="text" class="input num flex-1" dir="ltr" autocomplete="off" autocapitalize="off" spellcheck="false" minlength="8">
                            <button type="button" @click="make()" class="btn-ghost whitespace-nowrap">{{ __('Make one') }}</button>
                        </div>
                        @error('newPassword')<p class="error" role="alert">{{ $message }}</p>@enderror
                        <p class="text-[12px] text-muted mt-1.5">{{ __('At least 8 characters. The user is signed out everywhere and signs in with this one; send it to him yourself. It is not kept or shown again.') }}</p>
                    </div>
                    <div class="flex gap-2 justify-end">
                        <button type="button" wire:click="$set('showPassword', false)" class="btn-light">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn-brand" wire:loading.attr="disabled" wire:target="savePassword">{{ __('Save') }}</button>
                    </div>
                </form>
            </x-admin.modal>
        @endif
    @endif

    @if ($tab === 'billing')
        <div class="grid lg:grid-cols-3 gap-4 items-start">
            <div class="lg:col-span-2 space-y-4">
                <section class="card">
                    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-divider flex-wrap">
                        <span class="font-extrabold">{{ __('Invoices') }}</span>
                        @if ($can['billingManage'])<button type="button" wire:click="$set('showInvoice', true)" class="btn-ghost btn-sm">{!! icon('plus', 'w-4 h-4') !!} {{ __('New invoice') }}</button>@endif
                    </div>
                    <div class="overflow-x-auto"><table class="t">
                        <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Period') }}</th><th>{{ __('Total') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($invoices as $inv)
                            <tr>
                                <td class="num font-bold" dir="ltr">{{ $inv->number }}</td>
                                <td class="num text-[12.5px]" dir="ltr">{{ $inv->from_date->format('Y-m-d') }} → {{ $inv->to_date->format('Y-m-d') }}</td>
                                <td class="num font-bold">${{ money($inv->total) }}</td>
                                <td><x-admin.state :state="$inv->status" /></td>
                                <td class="text-end whitespace-nowrap">
                                    <a href="{{ route('admin.invoices.print', $inv) }}" target="_blank" class="btn-ghost btn-sm">{!! icon('print', 'w-4 h-4') !!}</a>
                                    @if ($can['billingManage'] && $inv->status === 'unpaid')
                                        <button type="button" wire:click="openPayment({{ $inv->id }})" class="btn-soft btn-sm">{{ __('Paid') }}</button>
                                        <button type="button" wire:click="cancelInvoice({{ $inv->id }})" wire:confirm="{{ __('Cancel this invoice?') }}" class="btn-ghost btn-sm">{!! icon('x', 'w-4 h-4') !!}</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-6">{{ __('No invoice yet.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table></div>
                </section>

                <section class="card">
                    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-divider">
                        <span class="font-extrabold">{{ __('Payments') }}</span>
                        @if ($can['billingManage'])<button type="button" wire:click="openPayment" class="btn-credit btn-sm">{!! icon('plus', 'w-4 h-4') !!} {{ __('Record a payment') }}</button>@endif
                    </div>
                    <div class="overflow-x-auto"><table class="t">
                        <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ __('Method') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Months') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($payments as $p)
                            <tr class="{{ $p->cancelled_at ? 'opacity-50 line-through' : '' }}">
                                <td class="num font-bold" dir="ltr">{{ $p->number }}</td>
                                <td class="num" dir="ltr">{{ $p->paid_on->format('Y-m-d') }}</td>
                                <td>{{ __($methods[$p->method] ?? $p->method) }}@if ($p->collected_by_seller)<span class="block text-[11.5px] text-accent-ink">{{ __('collected by reseller') }}</span>@endif</td>
                                <td class="num font-bold text-credit">${{ money($p->amount) }}</td>
                                <td class="num">{{ $p->months ?: '—' }}</td>
                                <td class="text-end whitespace-nowrap">
                                    <a href="{{ route('admin.payments.receipt', $p) }}" target="_blank" class="btn-ghost btn-sm">{!! icon('print', 'w-4 h-4') !!}</a>
                                    @if ($can['billingManage'] && ! $p->cancelled_at)
                                        <button type="button" wire:click="cancelPayment({{ $p->id }})" wire:confirm="{{ __('Cancel this payment? The months it added are taken back.') }}" class="btn-ghost btn-sm">{!! icon('x', 'w-4 h-4') !!}</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-6">{{ __('No payment yet.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table></div>
                </section>
            </div>

            <form wire:submit="saveSubscription" class="card p-4 space-y-3">
                <div class="font-extrabold">{{ __('Subscription') }}</div>
                <p class="text-[12.5px] text-muted">{{ __('A payment extends it by itself. Change it here only to correct it.') }}</p>
                <div><label class="field-label">{{ __('Status') }}</label><select wire:model="status" class="select h-10" @disabled(! $can['billingManage'])>@foreach (['trial', 'active', 'expired', 'cancelled'] as $st)<option value="{{ $st }}">{{ __('sub.'.$st) }}</option>@endforeach</select></div>
                <div><label class="field-label">{{ __('Plan') }}</label><select wire:model="planId" class="select h-10" @disabled(! $can['billingManage'])><option value="">—</option>@foreach ($plans as $p)<option value="{{ $p->id }}">{{ $p->name }} · ${{ money($p->price, 0) }}/{{ __('per.'.$p->period) }}</option>@endforeach</select></div>
                <div><label class="field-label">{{ __('Ends') }}</label><input type="date" wire:model="endsAt" class="input h-10 num" dir="ltr" @disabled(! $can['billingManage'])></div>
                @if ($can['billingManage'])<button class="btn-brand btn-sm">{{ __('Save') }}</button>@endif
            </form>
        </div>

        <x-admin.modal show="showInvoice" :title="__('New invoice')">
            <form wire:submit="createInvoice" class="space-y-3">
                <div><label class="field-label">{{ __('Plan') }}</label><select wire:model.live="invPlan" class="select"><option value="">{{ __('Subscription') }}</option>@foreach ($plans as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="field-label">{{ __('Months') }}</label><input wire:model="invMonths" type="number" class="input num" dir="ltr">@error('invMonths')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="field-label">{{ __('Price (USD)') }}</label><input wire:model="invPrice" class="input num" dir="ltr">@error('invPrice')<p class="error">{{ $message }}</p>@enderror</div>
                </div>
                <div><label class="field-label">{{ __('Note') }}</label><input wire:model="invNote" class="input"></div>
                <p class="text-[12.5px] text-muted">{{ __('The period starts where the current subscription ends.') }}</p>
                <button class="btn-brand w-full">{{ __('Create invoice') }}</button>
            </form>
        </x-admin.modal>

        <x-admin.modal show="showPayment" :title="__('Record a payment')">
            <form wire:submit="recordPayment" class="space-y-3">
                <div><label class="field-label">{{ __('For invoice') }}</label>
                    <select wire:model.live="payInvoice" class="select"><option value="">{{ __('No invoice') }}</option>@foreach ($openInvoices as $inv)<option value="{{ $inv->id }}">{{ $inv->number }} · ${{ money($inv->total) }}</option>@endforeach</select></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="field-label">{{ __('Amount (USD)') }}</label><input wire:model="payAmount" class="input num" dir="ltr">@error('payAmount')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="field-label">{{ __('Date') }}</label><input wire:model="payDate" type="date" class="input num" dir="ltr"></div>
                    <div><label class="field-label">{{ __('Method') }}</label><select wire:model="payMethod" class="select">@foreach ($methods as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
                    @if (! $payInvoice)<div><label class="field-label">{{ __('Extend by (months)') }}</label><input wire:model="payMonths" type="number" class="input num" dir="ltr"></div>@endif
                </div>
                <div><label class="field-label">{{ __('Reference (slip or transaction number)') }}</label><input wire:model="payReference" class="input"></div>
                <div><label class="field-label">{{ __('Note') }}</label><input wire:model="payNote" class="input"></div>
                @if ($tenant->seller)
                    <label class="flex items-center gap-2 text-[13.5px]"><input type="checkbox" wire:model="payBySeller" class="w-4 h-4"> {{ __(':name collected this money', ['name' => $tenant->seller->name]) }}</label>
                @endif
                <button class="btn-credit w-full">{{ __('Record payment') }}</button>
            </form>
        </x-admin.modal>
    @endif

    @if ($tab === 'system')
        <div class="grid lg:grid-cols-2 gap-4 items-start">
            <section class="card p-4 space-y-3">
                <div class="font-extrabold">{{ __('Domains') }}</div>
                @foreach ($tenant->domains as $d)
                    <div class="flex items-center gap-2 border-b border-divider pb-2">
                        <a href="https://{{ $d->domain }}" target="_blank" class="flex-1 num text-brand" dir="ltr">{{ $d->domain }}</a>
                        @if ($can['manage'] && $tenant->domains->count() > 1)<button type="button" wire:click="removeDomain({{ $d->id }})" wire:confirm="{{ __('Remove this domain?') }}" class="btn-ghost btn-sm">{!! icon('x', 'w-4 h-4') !!}</button>@endif
                    </div>
                @endforeach
                @if ($can['manage'])
                    <form wire:submit="addDomain" class="flex gap-2"><input x-latin wire:model="newDomain" class="input h-10 num" dir="ltr" placeholder="sarafi.af"><button class="btn-ghost h-10">{{ __('Add') }}</button></form>
                    @error('newDomain')<p class="error">{{ $message }}</p>@enderror
                    <p class="text-[12px] text-muted">{{ __('A domain of their own must point to the server first (A record to the server address).') }}</p>
                @endif
            </section>

            <section class="card">
                <div class="flex items-center justify-between px-4 py-3 border-b border-divider">
                    <span class="font-extrabold">{{ __('Backups') }}</span>
                    @if ($can['backups'])<button type="button" wire:click="backupNow" wire:loading.attr="disabled" class="btn-ghost btn-sm">{!! icon('upload', 'w-4 h-4') !!} <span wire:loading.remove wire:target="backupNow">{{ __('Back up now') }}</span><span wire:loading wire:target="backupNow">{{ __('Working…') }}</span></button>@endif
                </div>
                @forelse ($backups as $b)
                    <div class="row-link">
                        <span class="flex-1 min-w-0"><span class="block num text-[13px] truncate" dir="ltr">{{ basename($b->file) }}</span><span class="block text-[12px] text-muted">{{ __('backup.'.$b->kind) }} · {{ number_format($b->size / 1024, 0) }} KB</span></span>
                        @if ($can['backups'])<a href="{{ route('admin.backups.download', $b) }}" class="btn-ghost btn-sm">{!! icon('file', 'w-4 h-4') !!}</a>@endif
                    </div>
                @empty
                    <div class="px-4 py-6 text-center text-muted text-[13px]">{{ __('No backup yet. One is made every night.') }}</div>
                @endforelse
            </section>

            @if ($can['manage'] && $can['backups'])
                {{-- a client that only tried the system: empty its books so real work starts from nothing --}}
                <section class="card lg:col-span-2 border-debit/30">
                    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0"><div class="font-extrabold text-debit">{{ __('Wipe the entered data') }}</div>
                            <div class="text-[12.5px] text-muted">{{ __('For a client that tried the system and now starts for real. Transactions, exchanges, hawalas, closings and history are removed; users, settings, currencies and rates stay. A safety backup is made first.') }}</div></div>
                        <button type="button" wire:click="$set('showWipe', true)" class="btn-debit btn-sm">{!! icon('trash', 'w-4 h-4') !!} {{ __('Wipe data') }}</button>
                    </div>
                </section>
                <x-admin.modal show="showWipe" :title="__('Wipe the data of :name', ['name' => $tenant->name])">
                    <form wire:submit="wipe" class="space-y-4">
                        <p class="text-[13.5px]">{{ __('Every transaction, exchange, hawala, closing balance, notification and history line of this client will be removed, and all balances become zero. This cannot be undone from here; the safety backup made first can be restored from the list of backups.') }}</p>
                        <label class="flex items-start gap-2.5 p-3 rounded-[10px] border border-line bg-page cursor-pointer">
                            <input type="checkbox" wire:model="wipeAccounts" class="w-4 h-4 mt-0.5 accent-[#DC2626]">
                            <span><span class="block font-bold text-[13.5px]">{{ __('Also remove the accounts the client made') }}</span><span class="block text-[12px] text-muted">{{ __('Customers, sarafs, banks and expense types. The cash and walk-in accounts always stay.') }}</span></span>
                        </label>
                        <div>
                            <label class="field-label" for="wipe-id">{{ __('To confirm, type the client\'s id') }}: <span class="num font-extrabold text-debit" dir="ltr">{{ $tenant->id }}</span></label>
                            <input id="wipe-id" wire:model="wipeConfirm" class="input num" dir="ltr" autocomplete="off">
                            @error('wipeConfirm')<p class="error" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div class="flex gap-2 justify-end">
                            <button type="button" wire:click="$set('showWipe', false)" class="btn-light">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn-debit" wire:loading.attr="disabled" wire:target="wipe"><span wire:loading.remove wire:target="wipe">{{ __('Wipe data') }}</span><span wire:loading wire:target="wipe">{{ __('Working…') }}</span></button>
                        </div>
                    </form>
                </x-admin.modal>
            @endif

            <section class="card lg:col-span-2">
                <div class="flex items-center justify-between px-4 py-3 border-b border-divider">
                    <span class="font-extrabold">{{ __('Imports from the old system') }}</span>
                    @if ($can['manage'])<a href="{{ route('admin.import', $tenant) }}" wire:navigate class="text-[13px] font-bold text-brand">{{ __('New import') }}</a>@endif
                </div>
                @forelse ($imports as $i)
                    <a href="{{ route('admin.import', ['tenant' => $tenant, 'import' => $i->id]) }}" wire:navigate class="row-link">
                        <x-tone-icon :icon="$i->status === 'succeeded' ? 'check' : ($i->status === 'failed' ? 'x' : 'clock')" :tone="$i->status === 'succeeded' ? 'credit' : ($i->status === 'failed' ? 'debit' : 'accent')" size="w-9 h-9" />
                        <span class="flex-1 min-w-0"><span class="block font-bold text-[13.5px] truncate num" dir="ltr">{{ $i->file_name }}</span><span class="block text-[12px] text-muted">{{ __('import.'.$i->status) }} · <span class="num">{{ $i->created_at->format('Y-m-d H:i') }}</span></span></span>
                    </a>
                @empty
                    <div class="px-4 py-6 text-center text-muted text-[13px]">—</div>
                @endforelse
            </section>

            @if ($can['delete'])
                <section class="card lg:col-span-2 border-debit/30">
                    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0"><div class="font-extrabold text-debit">{{ __('Delete this client') }}</div>
                            <div class="text-[12.5px] text-muted">{{ __('Removes the client completely, with its database and all its data.') }}</div></div>
                        <button type="button" wire:click="$set('showDelete', true)" class="btn-debit btn-sm">{!! icon('trash', 'w-4 h-4') !!} {{ __('Delete client') }}</button>
                    </div>
                </section>
                <x-admin.modal show="showDelete" :title="__('Delete :name completely', ['name' => $tenant->name])">
                    <form wire:submit="deleteClient" class="space-y-4">
                        <p class="text-[13.5px] font-bold text-debit-ink">{{ __('This cannot be undone. Nothing is kept on the server.') }}</p>
                        <ul class="list-disc ps-5 text-[13px] space-y-1">
                            <li>{{ __('The database: accounts, transactions, users and settings, and the old data kept by imports') }}</li>
                            <li>{{ __('All backups and uploaded files of this client') }}</li>
                            <li>{{ __('Subscription, invoices, payments and support tickets') }}@if (bccomp($paidTotal ?: '0', '0', 2) > 0) — {{ __('payments of :a USD also leave your income reports', ['a' => number_format((float) $paidTotal, 2)]) }}@endif</li>
                        </ul>
                        <p class="text-[13px] text-muted">{{ __('If you may need the data later, first make a backup on this page and download it.') }}</p>
                        <div>
                            <label class="field-label" for="delete-id">{{ __('To confirm, type the client\'s id') }}: <span class="num font-extrabold text-debit" dir="ltr">{{ $tenant->id }}</span></label>
                            <input id="delete-id" wire:model="deleteConfirm" class="input num" dir="ltr" autocomplete="off">
                            @error('deleteConfirm')<p class="error" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div class="flex gap-2 justify-end">
                            <button type="button" wire:click="$set('showDelete', false)" class="btn-light">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn-debit" wire:loading.attr="disabled" wire:target="deleteClient"><span wire:loading.remove wire:target="deleteClient">{{ __('Delete for good') }}</span><span wire:loading wire:target="deleteClient">{{ __('Working…') }}</span></button>
                        </div>
                    </form>
                </x-admin.modal>
            @endif
        </div>
    @endif

    @if ($tab === 'support')
        <div class="grid lg:grid-cols-2 gap-4 items-start">
            <section class="card">
                <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('Support tickets') }}</div>
                @forelse ($tickets as $t)
                    <a href="{{ $can['tickets'] ? route('admin.tickets.show', $t) : '#' }}" wire:navigate class="row-link">
                        <span class="flex-1 min-w-0"><span class="block font-bold text-[13.5px] truncate">{{ $t->subject }}</span><span class="block text-[12px] text-muted"><span class="num">{{ $t->number }}</span> · {{ $t->last_message_at?->diffForHumans() }}</span></span>
                        <x-admin.state :state="$t->status" />
                    </a>
                @empty
                    <div class="px-4 py-6 text-center text-muted text-[13px]">{{ __('No ticket.') }}</div>
                @endforelse
            </section>
            <section class="card">
                <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('What the staff did') }}</div>
                @forelse ($logs as $l)
                    <div class="row-link text-[13px]">
                        <span class="flex-1 min-w-0"><span class="block font-semibold">{{ __('act.'.$l->action) }}</span>@if ($l->description)<span class="block text-[12px] text-muted truncate">{{ $l->description }}</span>@endif</span>
                        <span class="text-[12px] text-muted text-end">{{ $l->user?->name ?? '—' }}<span class="block num" dir="ltr">{{ $l->created_at?->format('Y-m-d H:i') }}</span></span>
                    </div>
                @empty
                    <div class="px-4 py-6 text-center text-muted text-[13px]">—</div>
                @endforelse
            </section>
        </div>
    @endif
</div>
