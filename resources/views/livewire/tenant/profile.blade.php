@php
$labels = [
    'created' => [__('New transactions by others'), __('Every entry, exchange or hawala another user saves.')],
    'edited' => [__('Edited transactions'), __('When someone changes an amount, account or date.')],
    'voided' => [__('Deleted transactions'), __('When someone deletes a transaction.')],
    'restored' => [__('Restored transactions'), __('When a deleted transaction is brought back.')],
    'hawala_pending' => [__('Incoming hawalas'), __('A new hawala is waiting to be paid.')],
    'subscription' => [__('Subscription'), __('Reminders before the subscription ends.')],
];
@endphp
<div class="grid lg:grid-cols-2 gap-4 items-start max-w-[1100px]">
    <div class="space-y-4">
        <form wire:submit="saveProfile" class="card p-4 space-y-3">
            <div class="font-extrabold">{{ __('Profile') }}</div>
            <div><label class="field-label">{{ __('Name') }}</label><input wire:model="name" class="input">@error('name')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="field-label">{{ __('Email') }}</label><input value="{{ auth()->user()->email }}" class="input bg-chip" dir="ltr" disabled></div>
            <div><label class="field-label">{{ __('Phone') }}</label><input wire:model="phone" type="tel" class="input" dir="ltr"></div>
            <button class="btn-brand">{{ __('Save') }}</button>
        </form>
        <section class="card p-4 space-y-3" id="language">
            <div>
                <div class="font-extrabold">{{ __('Language') }}</div>
                <div class="text-[12.5px] text-muted">{{ __('Only for you. The company language is set in Settings.') }}</div>
            </div>
            <div class="seg">
                @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                    <a href="{{ route('language', $code) }}" class="seg-item" aria-current="{{ app()->getLocale() === $code ? 'true' : 'false' }}">{{ $label }}</a>
                @endforeach
            </div>
        </section>
        <form wire:submit="savePassword" class="card p-4 space-y-3">
            <div class="font-extrabold">{{ __('Change password') }}</div>
            <div><label class="field-label">{{ __('Current password') }}</label><input x-latin wire:model="current" type="password" class="input" dir="ltr" autocomplete="current-password">@error('current')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="field-label">{{ __('New password') }}</label><input x-latin wire:model="password" type="password" class="input" dir="ltr" autocomplete="new-password">@error('password')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="field-label">{{ __('Repeat new password') }}</label><input x-latin wire:model="password_confirmation" type="password" class="input" dir="ltr" autocomplete="new-password"></div>
            <button class="btn-brand">{{ __('Change password') }}</button>
        </form>
    </div>
    <div class="card overflow-hidden" id="notify">
        <div class="px-4 py-3 border-b border-divider">
            <div class="font-extrabold">{{ __('Notifications I receive') }}</div>
            <div class="text-[12.5px] text-muted">{{ __('Shown on the bell; you never get notified about your own work.') }}</div>
        </div>
        @foreach ($labels as $key => [$title, $hint])
            <label class="flex items-center gap-3 px-4 py-3 border-b border-divider last:border-b-0 cursor-pointer">
                <span class="flex-1"><span class="block font-bold text-[14px]">{{ $title }}</span><span class="block text-[12.5px] text-muted">{{ $hint }}</span></span>
                <span class="relative inline-flex">
                    <input type="checkbox" wire:model.live="notify.{{ $key }}" class="peer sr-only">
                    <span class="w-11 h-6 rounded-full bg-[#C5D2D7] peer-checked:bg-brand transition-colors"></span>
                    <span class="absolute top-0.5 start-0.5 w-5 h-5 rounded-full bg-white shadow transition-transform peer-checked:translate-x-5 rtl:peer-checked:-translate-x-5"></span>
                </span>
            </label>
        @endforeach
    </div>
</div>
