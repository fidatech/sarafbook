@php $wa = config('atlas.support_whatsapp'); @endphp
<section class="site-wrap py-10 lg:py-14">
    <div class="relative overflow-hidden rounded-[28px] bg-brand text-white px-6 py-10 sm:px-12 sm:py-14 flex flex-wrap items-center justify-between gap-7">
        <div class="pointer-events-none absolute -start-16 -bottom-24 w-64 h-64 rounded-full bg-white/10" aria-hidden="true"></div>
        <div class="relative">
            <h2 class="site-h2 !text-white max-w-[560px]">{{ __('Open your sarafi\'s system today') }}</h2>
            <p class="mt-2 text-[16px] font-medium text-white/85">{{ __('No card needed. Your own system in one minute.') }}</p>
        </div>
        <div class="relative flex flex-wrap gap-3">
            <a href="{{ url('/register') }}" class="site-btn site-btn-accent">{{ __('Start your :n-day free trial', ['n' => (int) config('atlas.trial_days')]) }}</a>
            <a href="https://wa.me/{{ $wa }}" class="site-btn bg-white/15 text-white hover:bg-white/25">{!! icon('whatsapp') !!} {{ __('Ask on WhatsApp') }}</a>
        </div>
    </div>
</section>
