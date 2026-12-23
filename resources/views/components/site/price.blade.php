@php $trial = (int) config('atlas.trial_days'); @endphp
<div class="relative site-card ring-2 ring-brand p-7 sm:p-9">
    <span class="absolute -top-3.5 start-7 rounded-full bg-brand text-white px-3.5 py-1.5 text-[12.5px] font-extrabold">{{ __(':n days free', ['n' => $trial]) }}</span>
    <div class="flex items-baseline justify-between gap-4 pb-5 border-b border-divider"><span class="text-[16.5px] font-bold text-ink">{{ __('First payment') }}</span><span class="num text-[44px] font-extrabold leading-none text-ink">${{ number_format((int) config('atlas.price_first')) }}</span></div>
    <div class="flex items-baseline justify-between gap-4 py-5"><span class="text-[16.5px] font-bold text-ink">{{ __('Server and hosting, per year') }}</span><span class="num text-[44px] font-extrabold leading-none text-ink">${{ number_format((int) config('atlas.price_yearly')) }}</span></div>
    <a href="{{ url('/register') }}" class="site-btn site-btn-dark w-full">{{ __('Start your :n-day free trial', ['n' => $trial]) }}</a>
</div>
