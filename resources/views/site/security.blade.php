<x-site-layout :title="__('Security')">
    <x-site.head :eyebrow="__('Security')" :title="__('Your figures are yours alone.')"
                 :text="__('A sarafi\'s book is private. This is how SarafBook keeps it that way.')" />

    <section class="site-wrap grid sm:grid-cols-2 lg:grid-cols-3 gap-4 pb-3">
        @foreach ([
            ['building', '#e3eaff', __('Your own database'), __('Every company has its own database. Only your users can sign in, and every change is recorded with who made it.')],
            ['lock', '#e4f6ee', __('A secure connection, always'), __('Every address opens on HTTPS only. What travels between your phone and the server is encrypted.')],
            ['users', '#fff3d6', __('Roles for every user'), __('Owner, manager, cashier, viewer, or your own roles. Each user sees only what they may.')],
            ['eye', '#ffe3ea', __('Nothing disappears quietly'), __('A deleted or edited entry stays in a report with the user, the time and the figures before and after.')],
            ['upload', '#e4f6ee', __('Your own backup'), __('Download a file of your data whenever you want.')],
            ['check', '#e3eaff', __('Exact figures'), __('A double-entry ledger with four decimal places. Every balance can be traced back to its entries.')],
        ] as [$ic, $tone, $t, $d])
            <div class="site-card p-6">
                <span class="site-tile" style="background: {{ $tone }}">{!! icon($ic, 'w-6 h-6') !!}</span>
                <h2 class="mt-4 font-extrabold text-[18px]">{{ $t }}</h2>
                <p class="mt-1.5 text-[15.5px] leading-[1.85] font-medium text-muted">{{ $d }}</p>
            </div>
        @endforeach
    </section>

    <x-site.part tone="#fff3d6" :eyebrow="__('Audit log')" :title="__('Who did what, and when.')" shot="audit"
                 :text="__('Every sign-in and every change is written in the audit log with the user and the time. Filter it by user, kind and dates to find any change.')" />

    <x-site.cta />
</x-site-layout>
