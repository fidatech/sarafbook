@php $wa = config('atlas.support_whatsapp'); @endphp
<x-site-layout :title="__('Contact')">
    <x-site.head :eyebrow="__('Contact')" :title="__('Talk to the people who build it.')"
                 :text="__('SarafBook is made by Fida Technologies. Write to us in Dari, Pashto or English.')" />
    <section class="site-wrap pb-24 grid md:grid-cols-3 gap-5">
        <a href="https://wa.me/{{ $wa }}" class="block bg-white border border-line rounded-[16px] p-7 hover:border-brand">
            <div class="text-brand">{!! icon('whatsapp', 'w-7 h-7') !!}</div>
            <h2 class="mt-4 font-bold text-[19px]">{{ __('WhatsApp') }}</h2>
            <p class="mt-1 num text-[17px]">+{{ $wa }}</p>
            <p class="mt-3 text-[15px] leading-[1.9] text-muted">{{ __('The fastest way: questions, a demo, or moving from the old system.') }}</p>
        </a>
        <a href="mailto:info@fida.af" class="block bg-white border border-line rounded-[16px] p-7 hover:border-brand">
            <div class="text-brand">{!! icon('mail', 'w-7 h-7') !!}</div>
            <h2 class="mt-4 font-bold text-[19px]">{{ __('Email') }}</h2>
            <p class="mt-1 num text-[17px]">info@fida.af</p>
            <p class="mt-3 text-[15px] leading-[1.9] text-muted">{{ __('For offers, invoices and anything that needs a document.') }}</p>
        </a>
        <a href="https://fida.af" class="block bg-white border border-line rounded-[16px] p-7 hover:border-brand">
            <div class="text-brand">{!! icon('home', 'w-7 h-7') !!}</div>
            <h2 class="mt-4 font-bold text-[19px]">{{ __('Fida Technologies') }}</h2>
            <p class="mt-1 num text-[17px]">fida.af</p>
            <p class="mt-3 text-[15px] leading-[1.9] text-muted">{{ __('Our other systems for businesses in Afghanistan.') }}</p>
        </a>
    </section>
    <x-site.cta />
</x-site-layout>
