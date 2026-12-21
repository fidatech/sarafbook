@if ($paginator->hasPages())
    <nav class="flex items-center gap-1.5" aria-label="{{ __('Pages') }}">
        @if ($paginator->onFirstPage())
            <span class="btn-ghost btn-sm opacity-50">{{ __('Previous') }}</span>
        @else
            <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" class="btn-ghost btn-sm">{{ __('Previous') }}</button>
        @endif
        <span class="text-[13px] text-muted px-1 num">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" class="btn-ghost btn-sm">{{ __('Next') }}</button>
        @else
            <span class="btn-ghost btn-sm opacity-50">{{ __('Next') }}</span>
        @endif
    </nav>
@endif
