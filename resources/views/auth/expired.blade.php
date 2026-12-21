<x-layouts::guest :title="$suspended ? __('System paused') : __('Subscription ended')" :brand="$company">
    <div class="card p-6 text-center">
        <x-tone-icon icon="clock" tone="debit" class="mx-auto mb-4" size="w-14 h-14" />
        <h1 class="font-extrabold text-[19px] mb-2">{{ $suspended ? __('System paused') : __('Subscription ended') }}</h1>
        <p class="text-muted text-[14px] mb-5">{{ $suspended ? __('The system of :company is paused by Fida Technologies. Your data is safe. Contact us to continue.', ['company' => $company]) : __('The subscription of :company has ended. Your data is safe. Contact us to renew and continue.', ['company' => $company]) }}</p>
        <a href="https://wa.me/{{ $whatsapp ?: config('atlas.support_whatsapp') }}" class="btn-credit w-full">{!! icon('whatsapp') !!} {{ __('Contact on WhatsApp') }}</a>
        <form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf<button class="btn-ghost w-full">{{ __('Sign out') }}</button></form>
    </div>
</x-layouts::guest>
