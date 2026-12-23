<div class="bg-white border border-line rounded-[16px] p-7 sm:p-9">
    <div class="flex items-baseline justify-between gap-4 pb-5 border-b border-divider"><span class="text-[17px]">{{ __('First payment') }}</span><span class="num text-[40px] font-light">${{ number_format((int) config('atlas.price_first')) }}</span></div>
    <div class="flex items-baseline justify-between gap-4 py-5"><span class="text-[17px]">{{ __('Server and hosting, per year') }}</span><span class="num text-[40px] font-light">${{ number_format((int) config('atlas.price_yearly')) }}</span></div>
    <a href="{{ url('/register') }}" class="site-btn site-btn-dark w-full">{{ __('Start your :n-day free trial', ['n' => (int) config('atlas.trial_days')]) }}</a>
</div>
