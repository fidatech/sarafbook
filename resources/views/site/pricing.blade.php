@php $trial = (int) config('atlas.trial_days'); $wa = config('atlas.support_whatsapp'); @endphp
<x-site-layout :title="__('Pricing')">
    <section class="site-wrap pt-14 lg:pt-20 pb-16 lg:pb-24 grid lg:grid-cols-2 gap-12 items-start">
        <div>
            <p class="site-eyebrow">{{ __('Pricing') }}</p>
            <h1 class="site-h1">{{ __('One price. No surprises.') }}</h1>
            <p class="site-lead mt-6">{{ __('Every feature is included. Try it free first, then pay once to start and a small amount each year for the server.') }}</p>
        </div>
        <x-site.price />
    </section>

    <section class="border-t border-line bg-[#E6EEF1]">
        <div class="site-wrap py-16 lg:py-20 grid lg:grid-cols-3 gap-10">
            @foreach ([
                [__(':n days free', ['n' => $trial]), __('Sign up and use the whole system with your own data. No card and no payment to start.')],
                [__('First payment'), __('One payment when you decide to stay. It is paid once.')],
                [__('Server and hosting, per year'), __('Your own address on a secure connection, the server, and the new versions as they come out.')],
            ] as [$t, $d])
                <div><h2 class="font-bold text-[19px]">{{ $t }}</h2><p class="mt-2 text-[15.5px] leading-[1.95] text-muted">{{ $d }}</p></div>
            @endforeach
        </div>
    </section>

    <section class="border-t border-line">
        <div class="site-wrap py-16 lg:py-24 grid lg:grid-cols-2 gap-x-14 gap-y-8">
            <h2 class="site-h2">{{ __('What is included') }}</h2>
            <ul class="grid sm:grid-cols-2 gap-x-8 gap-y-3 text-[16px]">
                @foreach ([__('Unlimited users'), __('All currencies and accounts'), __('Exchange, hawala, reports'), __('Support on WhatsApp'), __('PDF, Excel and print'), __('Dari, Pashto and English'), __('Phone and computer'), __('Your own backup')] as $f)
                    <li class="flex gap-3"><span class="mt-[11px] w-1.5 h-1.5 rounded-full bg-accent shrink-0"></span>{{ $f }}</li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="border-t border-line">
        <div class="site-wrap py-16 lg:py-20 max-w-[820px]">
            <h2 class="site-h2">{{ __('Questions') }}</h2>
            <div class="mt-6 border-t border-line">
                @foreach ([
                    [__('What happens after the free trial?'), __('Your data stays. Pay to continue, or contact us on WhatsApp.')],
                    [__('How do I pay?'), __('Write to us on WhatsApp and we will tell you the ways to pay from where you are.')],
                ] as [$q, $a])
                    <details class="border-b border-line group"><summary class="py-5 font-bold text-[17px] cursor-pointer list-none flex justify-between gap-4">{{ $q }}<span class="text-brand group-open:rotate-45 transition">+</span></summary><p class="pb-5 text-[16px] leading-[1.95] text-muted">{{ $a }}</p></details>
                @endforeach
            </div>
            <a href="https://wa.me/{{ $wa }}" class="site-btn site-btn-line mt-8">{!! icon('whatsapp') !!} {{ __('Ask on WhatsApp') }}</a>
        </div>
    </section>

    <x-site.cta />
</x-site-layout>
