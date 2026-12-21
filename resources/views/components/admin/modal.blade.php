@props(['show', 'title', 'wide' => false])
{{-- A dialog bound to a Livewire boolean: <x-admin.modal show="showForm" :title="..."> --}}
@php $tid = 'dlg-'.\Illuminate\Support\Str::slug($show).'-title'; @endphp
<div x-data="{ open: $wire.entangle('{{ $show }}') }" x-show="open" x-cloak class="fixed inset-0 z-[70] flex items-end sm:items-center justify-center p-0 sm:p-4" @keydown.escape.window="open = false"
     role="dialog" aria-modal="true" aria-labelledby="{{ $tid }}">
    <div class="absolute inset-0 bg-ink/45" @click="open = false" aria-hidden="true"></div>
    <div x-show="open" x-transition class="relative w-full {{ $wide ? 'sm:max-w-[760px]' : 'sm:max-w-[520px]' }} max-h-[92dvh] overflow-y-auto overscroll-contain bg-white rounded-t-[18px] sm:rounded-[16px] shadow-[0_14px_38px_rgba(18,28,45,.2)]">
        <div class="sticky top-0 z-10 bg-white flex items-center justify-between gap-3 px-5 py-3.5 border-b border-divider">
            <h2 id="{{ $tid }}" class="font-extrabold text-[16px]">{{ $title }}</h2>
            <button type="button" class="dlg-close icon-btn w-9 h-9" @click="open = false" aria-label="{{ __('Close') }}">{!! icon('x', 'w-4 h-4') !!}</button>
        </div>
        <div class="p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))]">{{ $slot }}</div>
    </div>
</div>
