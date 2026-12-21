@php $rtl = \App\Http\Middleware\SetLocale::isRtl(); @endphp
<x-site-layout :title="__('Start free').' · '.__('SarafBook')">
    <section class="bg-gradient-to-b from-[#EAF2F4] to-white">
        <div class="max-w-[1120px] mx-auto px-4 lg:px-6 py-8 lg:py-14 grid lg:grid-cols-[minmax(0,1fr)_380px] gap-6 lg:gap-10 items-start">
            <form method="POST" action="{{ url('/register') }}" class="rounded-[24px] bg-white border border-line shadow-[0_20px_50px_rgba(20,36,43,.08)] overflow-hidden"
                  x-data="{
                      address: @js(old('address', '')), state: '', message: '', busy: false, t: null,
                      check() {
                          clearTimeout(this.t);
                          if (this.address.length < 3) { this.state = ''; return; }
                          this.state = 'checking';
                          this.t = setTimeout(async () => {
                              const r = await fetch('{{ url('/register/check') }}?name=' + encodeURIComponent(this.address)).then(r => r.json()).catch(() => null);
                              if (!r) { this.state = ''; return; }
                              if (r.name !== this.address) { this.address = r.name; }
                              this.state = r.ok ? 'ok' : 'taken'; this.message = r.message || '';
                          }, 350);
                      }
                  }" @submit="busy = true">
                @csrf
                <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">

                <div class="px-5 sm:px-8 pt-7 pb-5 border-b border-divider">
                    <h1 class="font-extrabold text-[24px] sm:text-[28px] leading-tight">{{ __('Open your sarafi\'s system') }}</h1>
                    <p class="text-muted mt-1.5">{{ __(':n days free. No card needed.', ['n' => $trialDays]) }}</p>
                </div>

                {{-- 1. Company --}}
                <div class="px-5 sm:px-8 py-6 space-y-4">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-full bg-brand text-white text-[13px] font-extrabold flex items-center justify-center num">1</span>
                        <h2 class="font-extrabold text-[16px]">{{ __('Your company') }}</h2>
                    </div>
                    <div>
                        <label class="field-label" for="company">{{ __('Company name') }}</label>
                        <input id="company" name="company" value="{{ old('company') }}" class="input" required autofocus placeholder="{{ __('e.g. Kabul Star Sarafi') }}">
                        @error('company')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <x-latin-input name="address" :label="__('Address of your system')" icon="link" :suffix="'.'.$base" lower
                                   x-model="address" x-on:input="check()" required autocomplete="off" maxlength="30" placeholder="kabulstar"
                                   x-bind:class="state === 'taken' ? 'border-debit!' : (state === 'ok' ? 'border-credit!' : '')">
                        <p class="text-[12.5px] mt-1.5 min-h-[18px]">
                            <span x-cloak x-show="state === 'checking'" class="text-muted">{{ __('Checking…') }}</span>
                            <span x-cloak x-show="state === 'ok'" class="text-credit font-semibold">✓ {{ __('This address is free:') }} <bdi dir="ltr" class="num" x-text="address + '.{{ $base }}'"></bdi></span>
                            <span x-cloak x-show="state === 'taken'" class="text-debit font-semibold" x-text="message"></span>
                            <span x-show="state === ''" class="text-muted">{{ __('English letters and digits. Your staff will open this address.') }}</span>
                        </p>
                    </x-latin-input>
                </div>

                {{-- 2. Owner --}}
                <div class="px-5 sm:px-8 py-6 space-y-4 border-t border-divider">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-full bg-brand text-white text-[13px] font-extrabold flex items-center justify-center num">2</span>
                        <h2 class="font-extrabold text-[16px]">{{ __('You, the owner') }}</h2>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="field-label" for="name">{{ __('Your name') }}</label>
                            <input id="name" name="name" value="{{ old('name') }}" class="input" required autocomplete="name">
                            @error('name')<p class="error">{{ $message }}</p>@enderror
                        </div>
                        <x-latin-input name="phone" type="tel" :label="__('Phone / WhatsApp')" icon="phone" :value="old('phone')" required autocomplete="tel" inputmode="tel" placeholder="+93 7XX XXX XXX" />
                    </div>
                    <x-latin-input name="email" type="email" :label="__('Email (you sign in with it)')" icon="mail" :value="old('email')" lower required autocomplete="email" inputmode="email" placeholder="name@example.com" />
                    <div class="grid sm:grid-cols-2 gap-4">
                        <x-latin-input name="password" type="password" :label="__('Password')" icon="lock" required minlength="8" autocomplete="new-password" :placeholder="__('At least 8 characters')" />
                        <x-latin-input name="password_confirmation" type="password" :label="__('Repeat password')" icon="lock" error="password_confirmation" required autocomplete="new-password" />
                    </div>
                </div>

                {{-- 3. Language --}}
                <div class="px-5 sm:px-8 py-6 space-y-4 border-t border-divider">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-full bg-brand text-white text-[13px] font-extrabold flex items-center justify-center num">3</span>
                        <h2 class="font-extrabold text-[16px]">{{ __('Language of the system') }}</h2>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                            <label class="cursor-pointer rounded-[14px] border border-line h-12 flex items-center justify-center gap-2 font-bold text-[14.5px] text-muted has-[:checked]:border-brand has-[:checked]:bg-brand-soft has-[:checked]:text-brand">
                                <input type="radio" name="locale" value="{{ $code }}" class="sr-only" @checked(old('locale', app()->getLocale()) === $code)> {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="px-5 sm:px-8 pb-7 pt-2 space-y-4">
                    <label class="flex items-start gap-3 rounded-[14px] bg-page p-4 text-[13.5px] leading-relaxed cursor-pointer">
                        <input type="checkbox" name="terms" value="1" class="w-5 h-5 mt-0.5 shrink-0 accent-brand" required @checked(old('terms'))>
                        <span>{{ __('I agree that my company\'s data is kept on SarafBook\'s servers and that Fida Technologies may contact me about my account.') }}</span>
                    </label>
                    @error('terms')<p class="error">{{ $message }}</p>@enderror

                    <button class="btn-brand w-full h-13 text-[16px]" :disabled="busy || state === 'taken'">
                        <span x-show="!busy">{{ __('Create my system') }}</span>
                        <span x-cloak x-show="busy" class="flex items-center gap-2">
                            <svg class="w-5 h-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity=".3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                            {{ __('Creating your system… about half a minute') }}
                        </span>
                    </button>
                    <p class="text-center text-[13.5px] text-muted">{{ __('Already have a system?') }} <a href="{{ url('/login') }}" class="font-bold text-brand">{{ __('Sign in') }}</a></p>
                </div>
            </form>

            <aside class="space-y-4 lg:sticky lg:top-24">
                <div class="rounded-[22px] bg-brand text-white p-6">
                    <div class="font-extrabold text-[18px]">{{ __('What you get') }}</div>
                    <ul class="mt-4 space-y-3 text-[14.5px]">
                        @foreach ([__('Your own address and your own database'), __('Credit, debit, exchange, hawala, expenses'), __('Statements, cash and profit reports'), __('Users with their own permissions'), __('Dari, Pashto and English')] as $li)
                            <li class="flex gap-2.5">{!! icon('check', 'w-5 h-5 text-accent shrink-0') !!} {{ $li }}</li>
                        @endforeach
                    </ul>
                </div>
                <a href="https://wa.me/{{ config('atlas.support_whatsapp') }}" class="flex items-center gap-3 rounded-[18px] border border-line bg-white p-4">
                    <x-tone-icon icon="whatsapp" tone="credit" />
                    <span><span class="block font-bold">{{ __('Need help?') }}</span><span class="block text-[13px] text-muted">{{ __('We set it up with you on WhatsApp.') }}</span></span>
                </a>
            </aside>
        </div>
    </section>
</x-site-layout>
