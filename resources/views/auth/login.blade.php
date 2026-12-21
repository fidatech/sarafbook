<x-layouts::guest :title="__('Sign in').' · '.$company" :brand="$company">
    <div class="rounded-[24px] bg-white border border-line shadow-[0_20px_50px_rgba(20,36,43,.10)] lg:shadow-none lg:border-0 p-6 sm:p-8 lg:p-0">
        @if (request('welcome'))
            <div class="mb-5 flex gap-3 rounded-[16px] bg-credit-soft text-credit-ink p-4">
                {!! icon('check', 'w-6 h-6 shrink-0') !!}
                <div><div class="font-extrabold">{{ __('Your system is ready!') }}</div><div class="text-[13.5px]">{{ __('Sign in with the email and password you chose. Save this address on your phone.') }}</div></div>
            </div>
        @endif
        <h1 class="font-extrabold text-[26px]">{{ __('Sign in') }}</h1>
        <p class="text-muted text-[14px] mt-1 mb-6">{{ __('Welcome back to :company.', ['company' => $company]) }}</p>
        <form method="POST" action="{{ $action }}" class="space-y-4" x-data="{ busy: false }" @submit="busy = true">
            @csrf
            <x-latin-input name="email" type="text" :label="__('Email')" icon="mail" :value="old('email', request('email'))" lower required autocomplete="username" inputmode="email" :autofocus="! request('email')" />
            <x-latin-input name="password" type="password" :label="__('Password')" icon="lock" error="password" required autocomplete="current-password" :autofocus="(bool) request('email')" />
            <label class="flex items-center gap-2 text-[14px] text-muted"><input type="checkbox" name="remember" value="1" checked class="w-4 h-4 accent-brand"> {{ __('Keep me signed in on this device') }}</label>
            <button class="btn-brand w-full h-12 text-[15px]" :disabled="busy">
                <span x-show="!busy">{{ __('Sign in') }}</span><span x-cloak x-show="busy">{{ __('Please wait…') }}</span>
            </button>
            <p class="text-center text-[13px] text-muted">{{ tenancy()->initialized ? __('Forgot your password? Ask your manager to set a new one in Users.') : __('Forgot your password? Reset it on the server with php artisan atlas:admin.') }}</p>
        </form>
    </div>
</x-layouts::guest>
