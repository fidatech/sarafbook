<x-site-layout :title="__('Security')">
    <x-site.head :eyebrow="__('Security')" :title="__('Your figures are yours alone.')"
                 :text="__('A sarafi\'s book is private. This is how SarafBook keeps it that way.')" />

    <section class="border-t border-line">
        <div class="site-wrap py-4">
            @foreach ([
                [__('Your own database'), __('Every company has its own database. Only your users can sign in, and every change is recorded with who made it.')],
                [__('A secure connection, always'), __('Every address opens on HTTPS only. What travels between your phone and the server is encrypted.')],
                [__('Roles for every user'), __('Owner, manager, cashier, viewer, or your own roles. Each user sees only what they may.')],
                [__('Nothing disappears quietly'), __('A deleted or edited entry stays in a report with the user, the time and the figures before and after.')],
                [__('Your own backup'), __('Download a file of your data whenever you want.')],
                [__('Exact figures'), __('A double-entry ledger with four decimal places. Every balance can be traced back to its entries.')],
            ] as [$t, $d])
                <div class="grid md:grid-cols-[1fr_1.4fr] gap-x-14 gap-y-2 py-9 border-b border-line last:border-0">
                    <h2 class="site-h2 !text-[24px]">{{ $t }}</h2>
                    <p class="site-lead">{{ $d }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <x-site.part tint :eyebrow="__('Audit log')" :title="__('Who did what, and when.')" shot="audit"
                 :text="__('Every sign-in and every change is written in the audit log with the user and the time. Filter it by user, kind and dates to find any change.')" />

    <x-site.cta />
</x-site-layout>
