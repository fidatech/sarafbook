@php $wa = config('atlas.support_whatsapp'); @endphp
<x-site-layout :title="__('Contact')">
    <x-site.head :eyebrow="__('Contact')" :title="__('Talk to the people who build it.')"
                 :text="__('SarafBook is made by Fida Technologies. Write to us in Dari, Pashto or English.')" />
    <section class="site-wrap pb-4 grid md:grid-cols-3 gap-4">
        <a href="https://wa.me/{{ $wa }}" class="site-card block p-7">
            <span class="site-tile" style="background: #e4f6ee">{!! icon('whatsapp', 'w-6 h-6') !!}</span>
            <h2 class="mt-4 font-extrabold text-[19px]">{{ __('WhatsApp') }}</h2>
            <p class="mt-1 num text-[17px]">+{{ $wa }}</p>
            <p class="mt-3 text-[15px] leading-[1.9] text-muted">{{ __('The fastest way: questions, a demo, or moving from the old system.') }}</p>
        </a>
        <a href="mailto:info@fida.af" class="site-card block p-7">
            <span class="site-tile" style="background: #e3eaff">{!! icon('mail', 'w-6 h-6') !!}</span>
            <h2 class="mt-4 font-extrabold text-[19px]">{{ __('Email') }}</h2>
            <p class="mt-1 num text-[17px]">info@fida.af</p>
            <p class="mt-3 text-[15px] leading-[1.9] text-muted">{{ __('For offers, invoices and anything that needs a document.') }}</p>
        </a>
        <a href="https://fida.af" class="site-card block p-7">
            <span class="site-tile" style="background: #fff3d6">{!! icon('home', 'w-6 h-6') !!}</span>
            <h2 class="mt-4 font-extrabold text-[19px]">{{ __('Fida Technologies') }}</h2>
            <p class="mt-1 num text-[17px]">fida.af</p>
            <p class="mt-3 text-[15px] leading-[1.9] text-muted">{{ __('Our other systems for businesses in Afghanistan.') }}</p>
        </a>
    </section>
    <x-site.cta />
</x-site-layout>
