@php $trial = (int) config('atlas.trial_days'); $wa = config('atlas.support_whatsapp'); @endphp
<x-site-layout :title="__('Pricing')">
    <section class="site-wrap pt-8 lg:pt-12 pb-10 lg:pb-14 grid lg:grid-cols-2 gap-x-12 gap-y-10 items-center">
        <div>
            <p class="site-eyebrow">{{ __('Pricing') }}</p>
            <h1 class="site-h1">{{ __('One price. No surprises.') }}</h1>
            <p class="site-lead mt-6">{{ __('Every feature is included. Try it free first, then pay once to start and a small amount each year for the server.') }}</p>
        </div>
        <x-site.price />
    </section>

    <section>
        <div class="site-wrap grid lg:grid-cols-3 gap-4">
            @foreach ([
                [__(':n days free', ['n' => $trial]), __('Sign up and use the whole system with your own data. No card and no payment to start.')],
                [__('First payment'), __('One payment when you decide to stay. It is paid once.')],
                [__('Server and hosting, per year'), __('Your own address on a secure connection, the server, and the new versions as they come out.')],
            ] as [$t, $d])
                <div class="rounded-[24px] p-6 sm:p-7" style="background: {{ ['#fff3d6', '#e4f6ee', '#e3eaff'][$loop->index] }}"><h2 class="font-extrabold text-[19px]">{{ $t }}</h2><p class="mt-2 text-[15.5px] leading-[1.85] font-medium text-[#33405e]">{{ $d }}</p></div>
            @endforeach
        </div>
    </section>

    <section class="site-wrap pt-4">
        <div class="site-card p-6 sm:p-10 grid lg:grid-cols-2 gap-x-14 gap-y-6">
            <h2 class="site-h2">{{ __('What is included') }}</h2>
            <ul class="grid sm:grid-cols-2 gap-x-8 gap-y-3 text-[16px] font-semibold text-ink">
                @foreach ([__('Unlimited users'), __('All currencies and accounts'), __('Exchange, hawala, reports'), __('Support on WhatsApp'), __('PDF, Excel and print'), __('Dari, Pashto and English'), __('Phone and computer'), __('Your own backup')] as $f)
                    <li class="flex gap-2.5"><span class="mt-0.5 text-brand shrink-0">{!! icon('check', 'w-5 h-5') !!}</span>{{ $f }}</li>
                @endforeach
            </ul>
        </div>
    </section>

    <section>
        <div class="site-wrap pt-10 lg:pt-14 !max-w-[860px]">
            <h2 class="site-h2">{{ __('Questions') }}</h2>
            <div class="mt-6">
                @foreach ([
                    [__('What happens after the free trial?'), __('Your data stays. Pay to continue, or contact us on WhatsApp.')],
                    [__('How do I pay?'), __('Write to us on WhatsApp and we will tell you the ways to pay from where you are.')],
                ] as [$q, $a])
                    <details class="site-card group mb-3 px-5 sm:px-6"><summary class="py-4 min-h-[56px] font-extrabold text-[16.5px] text-ink cursor-pointer list-none flex items-center justify-between gap-4 [&::-webkit-details-marker]:hidden">{{ $q }}<span class="w-8 h-8 rounded-full bg-brand-soft text-brand inline-flex items-center justify-center text-[20px] shrink-0 group-open:rotate-45 transition">+</span></summary><p class="pb-5 text-[16px] leading-[1.9] font-medium text-muted">{{ $a }}</p></details>
                @endforeach
            </div>
            <a href="https://wa.me/{{ $wa }}" class="site-btn site-btn-line mt-8">{!! icon('whatsapp') !!} {{ __('Ask on WhatsApp') }}</a>
        </div>
    </section>

    <x-site.cta />
</x-site-layout>
