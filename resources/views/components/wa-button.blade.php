@props(['tx', 'number' => null, 'has' => false, 'label' => false])
{{--
    The WhatsApp message of a transaction. With a saved number it opens WhatsApp for it; without one the message is
    copied, to be sent by hand (resources/js/app.js, [data-wa="copy"]).
--}}
<a href="{{ route('tx.whatsapp', $tx) }}" target="_blank" rel="noopener" data-wa="{{ $has ? 'send' : 'copy' }}" data-copied="{{ __('Message copied. Paste it in WhatsApp and send it.') }}"
   title="{{ $has ? __('Send on WhatsApp') : __('Copy the WhatsApp message (no number saved)') }}" aria-label="{{ $has ? __('Send on WhatsApp') : __('Copy the WhatsApp message (no number saved)') }}@if ($number) #{{ $number }}@endif"
   {{ $attributes->merge(['class' => $has ? 'act-wa' : 'act-copy']) }}>{!! icon($has ? 'whatsapp' : 'file', 'w-4 h-4') !!}@if ($label) {{ $has ? __('Send on WhatsApp') : __('Copy message') }}@endif</a>
