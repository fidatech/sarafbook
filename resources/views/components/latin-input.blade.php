@props(['name', 'label' => null, 'type' => 'text', 'icon' => null, 'suffix' => null, 'value' => null, 'lower' => false, 'error' => null])
{{--
    An input that is always English and left-to-right, even on a Dari or Pashto page: email, password, phone,
    company address. The icon sits on the left, the show-password eye and any suffix on the right.
--}}
@php
    $id = $attributes->get('id', $name);
    $password = $type === 'password';
    $err = $error ?? $name;
@endphp
<div data-field @if ($password) x-data="{ show: false }" @endif>
    @if ($label)<label class="field-label" for="{{ $id }}">{{ $label }}</label>@endif
    <div dir="ltr" class="flex items-stretch rounded-[14px] border bg-white overflow-hidden focus-within:outline-2 focus-within:outline-brand {{ $errors->has($err) ? 'border-debit' : 'border-line' }}"
         {{ $attributes->only('x-bind:class') }}>
        @if ($icon)
            <span class="flex items-center ps-3.5 text-muted">{!! icon($icon, 'w-[18px] h-[18px]') !!}</span>
        @endif
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if ($password) :type="show ? 'text' : 'password'" @endif
               value="{{ $password ? '' : $value }}" {{ $lower ? 'x-latin.lower' : 'x-latin' }}
               {{ $attributes->except(['id', 'x-bind:class'])->merge(['class' => 'flex-1 min-w-0 h-12 px-3.5 bg-transparent text-[15px] outline-none text-left placeholder:text-[#8A979C]']) }}>
        @if ($password)
            <button type="button" @click="show = !show" class="w-12 flex items-center justify-center text-muted hover:text-ink" :aria-pressed="show"
                    :aria-label="show ? @js(__('Hide password')) : @js(__('Show password'))" :title="show ? @js(__('Hide password')) : @js(__('Show password'))">
                <svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use href="/icons.svg#eye"/></svg>
                <svg x-cloak x-show="show" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use href="/icons.svg#eye-off"/></svg>
            </button>
        @endif
        @if ($suffix)
            <span class="flex items-center px-3.5 bg-chip text-muted text-[14px] font-semibold border-s border-line">{{ $suffix }}</span>
        @endif
    </div>
    <p data-latin-hint hidden class="text-[12.5px] text-accent-ink mt-1">{{ __('Use the English keyboard here.') }}</p>
    {{ $slot }}
    @error($err)<p class="error">{{ $message }}</p>@enderror
</div>
