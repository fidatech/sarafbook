@props(['title' => null, 'subtitle' => null, 'icon' => null, 'submit' => 'save', 'cancel' => null, 'saveLabel' => null, 'saveClass' => 'btn-brand', 'grid' => true])
{{-- A form the way the Fida Sarafi template lays it out: a card with a heading, the fields in two columns, Cancel and Save at the foot. --}}
<form wire:submit="{{ $submit }}" {{ $attributes->merge(['class' => 'card']) }}>
    @if ($title)
        <div class="card-header">
            <div class="flex items-center gap-3 min-w-0">
                @if ($icon)<span class="icon-soft">{!! fa($icon) !!}</span>@endif
                <div class="min-w-0"><h2 class="card-title">{{ $title }}</h2>@if ($subtitle)<p class="card-subtitle">{{ $subtitle }}</p>@endif</div>
            </div>
            {{ $tools ?? '' }}
        </div>
    @endif
    <div class="card-body {{ $grid ? 'form-grid' : 'space-y-4' }}">{{ $slot }}</div>
    <div class="card-footer">
        {{ $footer ?? '' }}
        @if ($cancel)<a href="{{ $cancel }}" wire:navigate class="btn-light">{{ __('Cancel') }}</a>@endif
        <button type="submit" class="{{ $saveClass }} min-w-[120px]" wire:loading.attr="disabled" wire:target="{{ $submit }}">
            <span wire:loading.remove wire:target="{{ $submit }}" class="inline-flex items-center gap-2">{!! fa('check') !!} {{ $saveLabel ?? __('Save') }}</span>
            <span wire:loading wire:target="{{ $submit }}">{{ __('Saving…') }}</span>
        </button>
    </div>
</form>
