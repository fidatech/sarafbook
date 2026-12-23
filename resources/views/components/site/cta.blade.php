@php $wa = config('atlas.support_whatsapp'); @endphp
<section class="border-t border-line">
    <div class="site-wrap py-16 lg:py-20 flex flex-wrap items-center justify-between gap-6">
        <h2 class="site-h2 max-w-[560px]">{{ __('Open your sarafi\'s system today') }}</h2>
        <div class="flex flex-wrap gap-3">
            <a href="{{ url('/register') }}" class="site-btn site-btn-accent">{{ __('Start your :n-day free trial', ['n' => (int) config('atlas.trial_days')]) }}</a>
            <a href="https://wa.me/{{ $wa }}" class="site-btn site-btn-line">{!! icon('whatsapp') !!} {{ __('Ask on WhatsApp') }}</a>
        </div>
    </div>
</section>
