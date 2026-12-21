<div x-data="{ open: $wire.entangle('open') }" @keydown.escape.window="open = false">
    <button type="button" @click="open = true; $nextTick(() => document.querySelector('[id^=rate-]')?.focus())" class="h-10 px-2.5 rounded-[10px] bg-accent/15 text-accent-ink hover:bg-accent/25 flex items-center gap-1.5 text-[12.5px] font-bold" title="{{ __('Today\'s rates') }}" aria-haspopup="dialog">
        {!! icon('trend', 'w-[17px] h-[17px]') !!}<span class="max-sm:hidden">{{ __('Rates') }}</span>
    </button>

    <template x-teleport="body">
            <div x-cloak x-show="open" class="fixed inset-0 z-[70] flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="rates-title"
                 x-data="{ amount: '', from: 'USD', to: '{{ $rows->first()['currency']->code ?? 'USD' }}', r: { USD: 1, @foreach ($rows as $row)'{{ $row['currency']->code }}': {{ (float) $row['currency']->rate_to_usd }}, @endforeach },
                     get result() { const a = parseFloat(String(this.amount).replace(/,/g, '')); if (!a || !this.r[this.from] || !this.r[this.to]) return ''; return (a / this.r[this.from] * this.r[this.to]).toLocaleString('en-US', { maximumFractionDigits: 2 }); } }">
                <div class="absolute inset-0 bg-ink/45" @click="open = false"></div>
                <form wire:submit="save" class="relative w-full sm:max-w-[620px] max-h-[92dvh] flex flex-col bg-white rounded-t-[18px] sm:rounded-[16px] shadow-[0_14px_38px_rgba(18,28,45,.2)]">
                    <div class="flex items-center gap-3 px-5 py-3.5 border-b border-divider">
                        <x-tone-icon icon="trend" tone="accent" size="w-10 h-10" />
                        <div class="flex-1 min-w-0">
                            <h2 id="rates-title" class="font-extrabold text-[16px]">{{ __('Today\'s rates') }}</h2>
                            <p class="text-[12.5px] text-muted">{{ now()->translatedFormat('l') }} · {{ \App\Support\Cal::long(now()) }} · {{ __('Type a new rate only where the price changed.') }}</p>
                        </div>
                        <button type="button" class="dlg-close icon-btn w-9 h-9" @click="open = false" aria-label="{{ __('Close') }}">{!! icon('x', 'w-4 h-4') !!}</button>
                    </div>

                    <div class="dlg-body overflow-y-auto">
                        @forelse ($rows as $row)
                            @php $c = $row['currency']; $now = \App\Livewire\Tenant\Rates::plain((string) $c->rate_to_usd); $bc = $base?->code ?? 'USD';
                                 $step = (float) $now >= 100 ? 0.5 : ((float) $now >= 10 ? 0.05 : 0.005); @endphp
                            <div class="px-5 py-3 border-b border-divider" wire:key="rate-{{ $c->id }}"
                                 x-data="{ v: $wire.entangle('rates.{{ $c->id }}'), now: {{ (float) $now }}, step: {{ $step }},
                                     get n() { const x = parseFloat(String(this.v ?? '').replace(/,/g, '')); return x > 0 ? x : null; },
                                     bump(d) { const dec = this.step < 0.01 ? 3 : (this.step < 0.1 ? 2 : 1); this.v = String(+(((this.n ?? this.now) + d * this.step).toFixed(dec))); },
                                     get pct() { return this.n ? ((this.n - this.now) / this.now * 100) : 0; } }">
                                <div class="flex items-center gap-3">
                                    <span class="w-11 h-11 rounded-[12px] bg-brand-soft text-brand font-extrabold text-[12.5px] num flex items-center justify-center shrink-0">{{ $c->code }}</span>
                                    <div class="flex-1 min-w-0">
                                        <div class="font-bold text-[14px] truncate">{{ $c->name() }}
                                            @if ($row['today'])<span class="chip bg-credit/10 text-credit h-5 text-[11px] ms-1">{{ __('Updated today') }}</span>@endif
                                        </div>
                                        {{-- the rate in words: 1 USD = 66.8 AFN --}}
                                        <div class="num font-extrabold text-[15px] text-brand" dir="ltr">1 {{ $bc }} = {{ $now }} {{ $c->code }}</div>
                                        <div class="flex flex-wrap items-center gap-x-2 text-[11.5px] text-muted num" dir="ltr">
                                            <span>1 {{ $c->code }} = {{ \App\Livewire\Tenant\Rates::inverse((string) $c->rate_to_usd) }} {{ $bc }}</span>
                                            @if ($row['prev'])<span class="{{ $row['move'] > 0 ? 'text-debit' : 'text-credit' }}">{{ $row['move'] > 0 ? '▲' : '▼' }} {{ __('was') }} {{ \App\Livewire\Tenant\Rates::plain($row['prev']) }}</span>@endif
                                            @if ($row['last'] && ! $row['today'])<span>{{ $row['last']->effective_at->cal() }}</span>@endif
                                        </div>
                                    </div>
                                    @if ($canEdit)
                                        <div class="shrink-0 w-[178px]">
                                            <label for="rate-{{ $c->id }}" class="block text-[11.5px] font-bold text-muted mb-1">{{ __('New rate') }}</label>
                                            <div class="flex items-stretch" dir="ltr">
                                                <button type="button" @click="bump(-1)" class="w-9 rounded-s-[9px] border border-e-0 border-[#D5DEE3] bg-page hover:bg-brand-soft font-extrabold text-[16px]" aria-label="{{ __('Lower') }} {{ $c->code }}">−</button>
                                                <input id="rate-{{ $c->id }}" @if ($loop->first) x-ref="first" @endif type="text" inputmode="decimal" dir="ltr" x-model="v" placeholder="{{ $now }}"
                                                       class="input num font-extrabold text-[15px] text-center rounded-none! min-w-0 flex-1 @error('rates.'.$c->id) border-debit! @enderror" autocomplete="off" @focus="$el.select()">
                                                <button type="button" @click="bump(1)" class="w-9 rounded-e-[9px] border border-s-0 border-[#D5DEE3] bg-page hover:bg-brand-soft font-extrabold text-[16px]" aria-label="{{ __('Raise') }} {{ $c->code }}">+</button>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                                @if ($canEdit)
                                    {{-- what the new price means, before it is saved --}}
                                    <div x-cloak x-show="n && n !== now" class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 rounded-[9px] bg-accent/10 border border-accent/30 px-3 py-1.5 text-[12.5px] num" dir="ltr">
                                        <span class="font-extrabold text-accent-ink">1 {{ $bc }} = <span x-text="n"></span> {{ $c->code }}</span>
                                        <span class="text-muted line-through">{{ $now }}</span>
                                        <span class="font-bold" :class="pct > 0 ? 'text-debit' : 'text-credit'" x-text="(pct > 0 ? '▲ +' : '▼ ') + pct.toFixed(2) + '%'"></span>
                                        <button type="button" @click="v = ''" class="ms-auto text-muted hover:text-debit font-bold" dir="auto">{{ __('Undo') }}</button>
                                    </div>
                                @endif
                            </div>
                            @error('rates.'.$c->id)<p class="px-5 py-1 text-[12px] text-debit bg-debit/5">{{ $c->code }}: {{ $message }}</p>@enderror
                        @empty
                            <p class="px-5 py-10 text-center text-muted text-[13.5px]">{{ __('No other currency is in use.') }}</p>
                        @endforelse

                        @if ($rows->isNotEmpty())
                            {{-- quick converter, worked out in the browser --}}
                            <div class="px-5 py-3.5 bg-[#F8FAFB]">
                                <div class="text-[12px] font-extrabold text-muted mb-2">{{ __('Quick conversion') }}</div>
                                <div class="flex flex-wrap items-center gap-2" dir="ltr">
                                    <input type="text" inputmode="decimal" x-model="amount" class="input num w-[120px] flex-1" placeholder="1,000" aria-label="{{ __('Amount') }}">
                                    <select x-model="from" class="select w-[100px] num" aria-label="{{ __('From') }}"><template x-for="(v, k) in r" :key="k"><option :value="k" x-text="k" :selected="k === from"></option></template></select>
                                    <span class="text-muted">→</span>
                                    <select x-model="to" class="select w-[100px] num" aria-label="{{ __('To') }}"><template x-for="(v, k) in r" :key="k"><option :value="k" x-text="k" :selected="k === to"></option></template></select>
                                    <span class="num font-extrabold text-[17px] text-brand min-w-[110px] text-end" x-text="result || '—'"></span>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="dlg-foot flex items-center justify-between gap-2 px-5 py-3 border-t border-divider">
                        @can('rates.manage')
                            <a href="{{ route('settings.currencies') }}" wire:navigate class="text-[13px] font-bold text-brand">{{ __('Currencies & rates') }}</a>
                        @else
                            <span></span>
                        @endcan
                        <div class="flex gap-2">
                            <button type="button" class="btn-ghost" @click="open = false">{{ $canEdit ? __('Cancel') : __('Close') }}</button>
                            @if ($canEdit && $rows->isNotEmpty())
                                <button type="submit" class="btn-brand" wire:loading.attr="disabled" wire:target="save">{!! icon('check', 'w-4 h-4') !!} {{ __('Save rates') }}</button>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
    </template>
</div>
