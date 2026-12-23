@php $wa = config('atlas.support_whatsapp'); @endphp
<x-site-layout :title="__('Old system')">
    <x-site.head :eyebrow="__('Using our earlier sarafi system?')" :title="__('Move over with every balance exactly as it is')"
                 :text="__('We bring all your accounts, entries, exchanges, hawalas and users. Then every account balance and every statement line is compared with the old system. If even one figure differs, nothing changes.')">
        <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode(__('I want to move my sarafi to SarafBook')) }}" class="site-btn site-btn-dark mt-7">{!! icon('whatsapp') !!} {{ __('Ask us to move you') }}</a>
    </x-site.head>

    <section class="site-wrap">
        <div class="site-card p-6 sm:p-10 grid lg:grid-cols-2 gap-10 items-center">
            <div>
                <h2 class="site-h2">{{ __('Checked figure by figure') }}</h2>
                <ul class="mt-6 space-y-3 text-[16px]">
                    @foreach ([__('Same emails and passwords for your users'), __('Deleted entries kept in the history'), __('Your old data stays safe in a backup')] as $p)
                        <li class="flex gap-2.5 font-semibold text-ink"><span class="mt-0.5 text-brand shrink-0">{!! icon('check', 'w-5 h-5') !!}</span>{{ $p }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="bg-[#f3f6fb] rounded-[20px] overflow-hidden">
                @foreach ([__('Account balances'), __('Cash per currency'), __('Statement lines and running balances'), __('Deleted entries'), __('Hawalas and exchanges'), __('Users and passwords')] as $row)
                    <div class="flex items-center justify-between gap-4 px-5 py-4 border-b border-divider last:border-0"><span class="font-bold text-ink">{{ $row }}</span><span class="chip bg-credit-soft text-credit-ink h-7 px-3 text-[13px]">{{ __('identical') }}</span></div>
                @endforeach
            </div>
        </div>
    </section>

    <section>
        <div class="site-wrap pt-10 lg:pt-14">
            <h2 class="site-h2">{{ __('How the move goes') }}</h2>
            <div class="mt-7 grid md:grid-cols-3 gap-4">
                @foreach ([
                    [__('You send us a message'), __('Tell us the name of your sarafi on WhatsApp. We take a copy of your old data; your old system keeps working.')],
                    [__('We load and compare'), __('The copy is loaded into your new system and every balance and statement line is compared with the old one.')],
                    [__('You sign in and continue'), __('The same users, emails and passwords. You carry on from the last entry.')],
                ] as $i => [$t, $d])
                    <div class="rounded-[24px] p-6 sm:p-7" style="background: {{ ['#fff3d6', '#e4f6ee', '#e3eaff'][$i] }}"><div class="num w-11 h-11 rounded-full bg-white text-ink font-extrabold text-[19px] inline-flex items-center justify-center">{{ $i + 1 }}</div><h3 class="mt-4 font-extrabold text-[19px]">{{ $t }}</h3><p class="mt-1.5 text-[15.5px] leading-[1.85] font-medium text-[#33405e]">{{ $d }}</p></div>
                @endforeach
            </div>
        </div>
    </section>

    <x-site.cta />
</x-site-layout>
