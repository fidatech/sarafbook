@php $wa = config('atlas.support_whatsapp'); @endphp
<x-site-layout :title="__('Questions')">
    <x-site.head :eyebrow="__('Questions')" :title="__('What people ask before they start.')" />
    <section class="site-wrap pb-6">
        <div class="max-w-[860px]">
            @foreach ([
                [__('Is my data safe and private?'), __('Every company has its own database. Only your users can sign in, and every change is recorded with who made it.')],
                [__('Does it work with weak internet?'), __('Yes. After the first visit the app is kept on the phone, and each page needs only a few kilobytes.')],
                [__('Can I use it on my phone?'), __('Yes, it works like an app on Android and iPhone, and you can add it to the home screen.')],
                [__('Which currencies can I use?'), __('Any: dollar, afghani, kaldar, euro, dirham, riyal, toman and more. You set the rates.')],
                [__('Which languages and dates does it have?'), __('Dari, Pashto and English; Shamsi, Qamari or Gregorian dates. Each user picks their own.')],
                [__('Can I print and send reports?'), __('Every report and statement prints and goes to PDF and Excel. A customer\'s entry or balance can be sent on WhatsApp.')],
                [__('I use your earlier sarafi system. Can I move?'), __('Yes. We bring your accounts, entries, hawalas and users, and compare every balance with the old system.')],
                [__('What does it cost?'), __(':first dollars once to start and :yearly dollars a year for the server, after a free trial of :n days.', ['first' => (int) config('atlas.price_first'), 'yearly' => (int) config('atlas.price_yearly'), 'n' => (int) config('atlas.trial_days')])],
                [__('What happens after the free trial?'), __('Your data stays. Pay to continue, or contact us on WhatsApp.')],
            ] as [$q, $a])
                <details class="site-card group mb-3 px-5 sm:px-6"><summary class="py-4 min-h-[56px] font-extrabold text-[16.5px] text-ink cursor-pointer list-none flex items-center justify-between gap-4 [&::-webkit-details-marker]:hidden">{{ $q }}<span class="w-8 h-8 rounded-full bg-brand-soft text-brand inline-flex items-center justify-center text-[20px] shrink-0 group-open:rotate-45 transition">+</span></summary><p class="pb-5 text-[16px] leading-[1.9] font-medium text-muted">{{ $a }}</p></details>
            @endforeach
        </div>
        <p class="mt-10 site-lead">{{ __('Did not find your question?') }}</p>
        <a href="https://wa.me/{{ $wa }}" class="site-btn site-btn-dark mt-4">{!! icon('whatsapp') !!} {{ __('Ask on WhatsApp') }}</a>
    </section>
    <x-site.cta />
</x-site-layout>
