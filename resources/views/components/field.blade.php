@props(['label', 'for' => null, 'error' => null, 'help' => null, 'required' => false, 'wide' => false])
{{-- One labelled field of a form. wide: takes the whole row. --}}
<div {{ $attributes->merge(['class' => $wide ? 'sm:col-span-2' : '']) }}>
    <label class="field-label" @if ($for) for="{{ $for }}" @endif>{{ $label }}@if ($required) <span class="text-debit" aria-hidden="true">*</span>@endif</label>
    {{ $slot }}
    @if ($help)<p class="field-help">{{ $help }}</p>@endif
    @if ($error) @error($error)<p class="error" role="alert">{{ $message }}</p>@enderror @endif
</div>
