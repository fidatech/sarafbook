{{-- Reports and Administration: a directory. Groups of button tiles: icon, one live figure, name, what it is. --}}
<div class="space-y-5 lg:space-y-6" x-data="{ q: '' }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-[13.5px] text-muted">{{ $intro }}</p>
        <label class="relative w-full sm:w-[280px]">
            <span class="absolute inset-y-0 start-3 flex items-center text-muted">{!! icon('search', 'w-4 h-4') !!}</span>
            <input type="search" x-model="q" class="input ps-9 h-10" placeholder="{{ __('Find a page') }}" aria-label="{{ __('Find a page') }}">
        </label>
    </div>

    @php $toneColor = ['brand' => '#0E4A5C', 'accent' => '#B97A14', 'credit' => '#15803D', 'debit' => '#DC2626', 'muted' => '#56666E']; @endphp
    @foreach ($groups as $group)
        <section x-show="!q.trim() || [...$el.querySelectorAll('[data-hit]')].some((e) => e.dataset.find.includes(q.trim().toLowerCase()))" aria-labelledby="hub-{{ $loop->index }}">
            <header class="flex items-center gap-2.5 mb-2.5">
                <span class="w-1 h-4 rounded-full bg-accent" aria-hidden="true"></span>
                <h2 id="hub-{{ $loop->index }}" class="font-extrabold text-[15px]">{{ $group['group'] }}</h2>
                <span class="num text-[11.5px] font-bold text-muted bg-white border border-line rounded-full px-2 py-0.5">{{ count($group['items']) }}</span>
                <span class="flex-1 h-px bg-line" aria-hidden="true"></span>
            </header>
            <div class="grid grid-cols-2 {{ count($group['items']) % 4 === 0 ? 'xl:grid-cols-4' : 'lg:grid-cols-3' }} gap-2.5 lg:gap-4">
                @foreach ($group['items'] as $item)
                    @php $fig = $item['figure'] ? ($figures[$item['figure']] ?? null) : null; @endphp
                    <a href="{{ route($item['route'], $item['params'] ?? []) }}" @if (empty($item['download'])) wire:navigate @else data-download @endif data-hit data-find="{{ mb_strtolower($item['label'].' '.$item['text']) }}" class="hub-tile group"
                       style="--t: {{ $toneColor[$item['tone']] ?? $toneColor['brand'] }}"
                       x-bind:hidden="!!q.trim() && !$el.dataset.find.includes(q.trim().toLowerCase())">
                        <span class="flex items-start justify-between gap-2">
                            <span class="hub-tile-icon">{!! icon($item['icon'], 'w-[22px] h-[22px]') !!}</span>
                            @if ($fig)
                                <span class="text-end min-w-0">
                                    <span class="block num font-extrabold text-[16px] lg:text-[19px] leading-tight truncate" style="color: var(--t)">{{ $fig[0] }}</span>
                                    <span class="block text-[11px] lg:text-[11.5px] text-muted leading-tight">{{ $fig[1] }}</span>
                                </span>
                            @endif
                        </span>
                        <span class="block mt-3 font-extrabold text-[14.5px] lg:text-[15.5px] leading-snug">{{ $item['label'] }}</span>
                        <span class="block mt-1 text-[12.5px] text-muted leading-snug line-clamp-2 max-sm:hidden">{{ $item['text'] }}</span>
                        <span class="hub-tile-foot">
                            <span>{{ empty($item['download']) ? __('Open') : __('Download') }}</span>
                            <span class="hub-tile-arrow">{!! icon('back', 'w-3.5 h-3.5 rtl:rotate-180') !!}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
