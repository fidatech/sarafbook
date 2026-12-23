@php $wa = config('atlas.support_whatsapp'); @endphp
<x-site-layout :title="__('Old system')">
    <x-site.head :eyebrow="__('Using our earlier sarafi system?')" :title="__('Move over with every balance exactly as it is')"
                 :text="__('We bring all your accounts, entries, exchanges, hawalas and users. Then every account balance and every statement line is compared with the old system. If even one figure differs, nothing changes.')">
        <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode(__('I want to move my sarafi to SarafBook')) }}" class="site-btn site-btn-accent mt-8">{!! icon('whatsapp') !!} {{ __('Ask us to move you') }}</a>
    </x-site.head>

    <section class="border-t border-line bg-[#E6EEF1]">
        <div class="site-wrap py-16 lg:py-20 grid lg:grid-cols-2 gap-12 items-start">
            <div>
                <h2 class="site-h2">{{ __('Checked figure by figure') }}</h2>
                <ul class="mt-6 space-y-3 text-[16px]">
                    @foreach ([__('Same emails and passwords for your users'), __('Deleted entries kept in the history'), __('Your old data stays safe in a backup')] as $p)
                        <li class="flex gap-3"><span class="mt-[11px] w-1.5 h-1.5 rounded-full bg-accent shrink-0"></span>{{ $p }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="bg-white border border-line rounded-[14px] overflow-hidden">
                @foreach ([__('Account balances'), __('Cash per currency'), __('Statement lines and running balances'), __('Deleted entries'), __('Hawalas and exchanges'), __('Users and passwords')] as $row)
                    <div class="flex items-center justify-between gap-4 px-5 py-4 border-b border-divider last:border-0"><span class="font-semibold">{{ $row }}</span><span class="chip bg-credit-soft text-credit-ink h-7 px-3 text-[13px]">{{ __('identical') }}</span></div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="border-t border-line">
        <div class="site-wrap py-16 lg:py-24">
            <h2 class="site-h2">{{ __('How the move goes') }}</h2>
            <div class="mt-10 grid md:grid-cols-3 gap-8">
                @foreach ([
                    [__('You send us a message'), __('Tell us the name of your sarafi on WhatsApp. We take a copy of your old data; your old system keeps working.')],
                    [__('We load and compare'), __('The copy is loaded into your new system and every balance and statement line is compared with the old one.')],
                    [__('You sign in and continue'), __('The same users, emails and passwords. You carry on from the last entry.')],
                ] as $i => [$t, $d])
                    <div class="border-t-2 border-brand pt-5"><div class="num text-[34px] font-light text-brand">{{ $i + 1 }}</div><h3 class="mt-1 font-bold text-[19px]">{{ $t }}</h3><p class="mt-2 text-[15.5px] leading-[1.95] text-muted">{{ $d }}</p></div>
                @endforeach
            </div>
        </div>
    </section>

    <x-site.cta />
</x-site-layout>
