<div class="space-y-4">
    <p class="text-[13.5px] text-muted">{{ __('Each company that registers on the website gets its system at once, on trial. Call them, help them start, and mark them contacted.') }}</p>
    <div class="flex gap-1.5 overflow-x-auto pb-1">
        @foreach (['new' => __('New'), 'contacted' => __('Contacted'), 'rejected' => __('Rejected'), 'all' => __('All')] as $k => $l)
            <button type="button" wire:click="$set('show', '{{ $k }}')" class="chip h-9 px-3.5 text-[13px] whitespace-nowrap {{ $show === $k ? 'bg-brand text-white' : 'bg-white border border-line text-ink' }}">{{ $l }} <span class="num opacity-70">{{ $k === 'all' ? $counts->sum() : ($counts[$k] ?? 0) }}</span></button>
        @endforeach
    </div>
    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-3">
        @forelse ($rows as $t)
            @php $phone = $t->owner_phone ?? $t->phone; @endphp
            <div class="card p-4 flex flex-col gap-3">
                <div class="flex items-start gap-3">
                    <x-company-badge :name="$t->name" size="w-11 h-11" />
                    <div class="flex-1 min-w-0">
                        <a href="{{ route('admin.clients.show', $t) }}" wire:navigate class="block font-extrabold truncate hover:text-brand">{{ $t->name }}</a>
                        <div class="text-[12px] text-muted num" dir="ltr">{{ $t->domains->first()?->domain }}</div>
                    </div>
                    <x-admin.state :state="$t->review" />
                </div>
                <dl class="text-[13px] space-y-1">
                    <div class="flex justify-between gap-2"><dt class="text-muted">{{ __('Owner') }}</dt><dd class="font-semibold">{{ $t->owner_name ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-muted">{{ __('Phone') }}</dt><dd class="font-semibold num" dir="ltr">{{ $phone ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-muted">{{ __('Email') }}</dt><dd class="font-semibold truncate" dir="ltr">{{ $t->owner_email ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-muted">{{ __('Signed up') }}</dt><dd class="font-semibold">{{ $t->created_at?->diffForHumans() }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-muted">{{ __('Trial ends') }}</dt><dd class="font-semibold num" dir="ltr">{{ $t->subscription?->until()?->format('Y-m-d') ?? '—' }}</dd></div>
                </dl>
                <div class="flex gap-2 flex-wrap mt-auto">
                    @if ($phone)<a href="https://wa.me/{{ preg_replace('/\D+/', '', $phone) }}" target="_blank" rel="noopener" class="btn-soft btn-sm">{!! icon('whatsapp', 'w-4 h-4') !!} WhatsApp</a>@endif
                    @if ($canManage)
                        @if ($t->review !== 'contacted')<button type="button" wire:click="mark('{{ $t->id }}', 'contacted')" class="btn-ghost btn-sm">{!! icon('check', 'w-4 h-4') !!} {{ __('Contacted') }}</button>@endif
                        @if ($t->review !== 'rejected')<button type="button" wire:click="mark('{{ $t->id }}', 'rejected')" wire:confirm="{{ __('Reject this sign-up? Its system is suspended.') }}" class="btn-ghost btn-sm text-debit">{{ __('Reject') }}</button>@endif
                    @endif
                </div>
            </div>
        @empty
            <div class="card p-10 text-center text-muted md:col-span-2 xl:col-span-3">{{ __('No sign-up here.') }}</div>
        @endforelse
    </div>
</div>
