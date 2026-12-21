<div class="max-w-[760px]">
    <x-settings-tabs />
    <div class="space-y-4">
        {{-- Logo --}}
        <section class="card p-4 lg:p-5">
            <div class="font-extrabold mb-1">{{ __('Logo') }}</div>
            <p class="text-[13px] text-muted mb-4">{{ __('Shown in the menu, on the sign-in page and on printed statements. PNG or JPG, square works best.') }}</p>
            <div class="flex items-center gap-4">
                <div class="w-20 h-20 rounded-[18px] border border-line bg-page flex items-center justify-center overflow-hidden shrink-0">
                    @if ($logoUrl)
                        <img src="{{ $logoUrl }}" alt="" class="w-full h-full object-contain">
                    @else
                        <span class="text-[30px] font-extrabold text-brand">{{ mb_substr($company_name ?: '?', 0, 1) }}</span>
                    @endif
                </div>
                <div class="flex flex-wrap gap-2 items-center">
                    <label class="btn-ghost cursor-pointer">
                        {!! icon('upload', 'w-4 h-4') !!} {{ $logoUrl ? __('Change logo') : __('Upload logo') }}
                        <input type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp" class="sr-only">
                    </label>
                    @if ($logoUrl)
                        <button type="button" wire:click="removeLogo" wire:confirm="{{ __('Remove the logo?') }}" class="btn-ghost text-debit">{!! icon('trash', 'w-4 h-4') !!} {{ __('Remove') }}</button>
                    @endif
                    <span wire:loading wire:target="logo" class="text-[13px] text-muted">{{ __('Uploading…') }}</span>
                </div>
            </div>
            @error('logo')<p class="error mt-2">{{ $message }}</p>@enderror
        </section>

        <form wire:submit="save" class="card p-4 lg:p-5 space-y-4">
            <div><label class="field-label" for="company_name">{{ __('Company name') }}</label><input id="company_name" wire:model="company_name" class="input">@error('company_name')<p class="error">{{ $message }}</p>@enderror</div>

            <div>
                <span class="field-label">{{ __('Phone numbers') }}</span>
                <div class="space-y-2">
                    @foreach ($phones as $i => $phone)
                        <div class="flex gap-2" wire:key="phone-{{ $i }}">
                            <div dir="ltr" class="flex-1 flex items-stretch rounded-[14px] border border-line bg-white overflow-hidden focus-within:outline-2 focus-within:outline-brand">
                                <span class="flex items-center ps-3.5 text-muted">{!! icon('phone', 'w-[18px] h-[18px]') !!}</span>
                                <input wire:model="phones.{{ $i }}" type="tel" inputmode="tel" x-latin class="flex-1 min-w-0 h-12 px-3.5 bg-transparent text-[15px] outline-none text-left" placeholder="+93 7XX XXX XXX">
                            </div>
                            @if (count($phones) > 1)
                                <button type="button" wire:click="removePhone({{ $i }})" class="icon-btn h-12 w-12 text-muted" title="{{ __('Remove') }}">{!! icon('x', 'w-4 h-4') !!}</button>
                            @endif
                        </div>
                        @error('phones.'.$i)<p class="error">{{ $message }}</p>@enderror
                    @endforeach
                </div>
                @if (count($phones) < 6)
                    <button type="button" wire:click="addPhone" class="mt-2 text-[13.5px] font-bold text-brand">+ {{ __('Add another number') }}</button>
                @endif
            </div>

            <div>
                <label class="field-label" for="company_email">{{ __('Email') }}</label>
                <div dir="ltr" class="flex items-stretch rounded-[14px] border border-line bg-white overflow-hidden focus-within:outline-2 focus-within:outline-brand">
                    <span class="flex items-center ps-3.5 text-muted">{!! icon('mail', 'w-[18px] h-[18px]') !!}</span>
                    <input id="company_email" wire:model="company_email" type="email" inputmode="email" x-latin.lower class="flex-1 min-w-0 h-12 px-3.5 bg-transparent text-[15px] outline-none text-left" placeholder="info@example.com">
                </div>
                @error('company_email')<p class="error">{{ $message }}</p>@enderror
            </div>

            <div><label class="field-label" for="company_address">{{ __('Address') }}</label><textarea id="company_address" wire:model="company_address" rows="2" class="input h-auto py-3" placeholder="{{ __('e.g. Sarai Shahzada, 2nd floor, shop 14, Kabul') }}"></textarea></div>

            <div><label class="field-label" for="locale">{{ __('Default language') }}</label>
                <select id="locale" wire:model="locale" class="select">
                    @foreach (\App\Http\Middleware\SetLocale::LOCALES as $c => $l)<option value="{{ $c }}">{{ $l }}</option>@endforeach
                </select>
            </div>
            <div><label class="field-label" for="calendar">{{ __('Default calendar') }}</label>
                <select id="calendar" wire:model="calendar" class="select">
                    <option value="gregorian">{{ __('Gregorian') }}</option><option value="shamsi">{{ __('Hijri Shamsi') }}</option><option value="qamari">{{ __('Hijri Qamari') }}</option>
                </select>
                <p class="field-help">{{ __('Each user can choose their own from the top bar.') }}</p>
            </div>
            <div><label class="field-label" for="statement_footer">{{ __('Text at the bottom of printed statements') }}</label><textarea id="statement_footer" wire:model="statement_footer" rows="2" class="input h-auto py-3"></textarea></div>
            <button class="btn-brand">{!! icon('check') !!} {{ __('Save') }}</button>
        </form>
    </div>
</div>
