<div class="grid lg:grid-cols-3 gap-4 items-start">
    <x-slot:actions><button type="button" wire:click="$set('showForm', true)" class="btn-brand btn-sm h-10">{!! icon('plus', 'w-4 h-4') !!} {{ __('Ask for help') }}</button></x-slot:actions>
    <div class="space-y-3">
        @if ($whatsapp)
            <a href="https://wa.me/{{ preg_replace('/\D+/', '', $whatsapp) }}" target="_blank" rel="noopener" class="card p-4 flex items-center gap-3 hover:border-brand/30">
                <x-tone-icon icon="whatsapp" tone="credit" /><span class="flex-1"><span class="block font-bold">{{ __('WhatsApp support') }}</span><span class="block text-[12.5px] text-muted num" dir="ltr">{{ $whatsapp }}</span></span>
            </a>
        @endif
        <button type="button" wire:click="$set('showForm', true)" class="lg:hidden btn-brand w-full">{!! icon('plus', 'w-4 h-4') !!} {{ __('Ask for help') }}</button>
        <div class="card">
            <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('Your requests') }}</div>
            @forelse ($tickets as $t)
                <button type="button" wire:click="$set('open', '{{ $t->id }}')" class="row-link w-full text-start {{ (string) $t->id === $open ? 'bg-brand-soft' : '' }}">
                    <span class="flex-1 min-w-0"><span class="block font-bold text-[13.5px] truncate">{{ $t->subject }}</span><span class="block text-[12px] text-muted">{{ $t->last_message_at?->diffForHumans() }}</span></span>
                    <span class="chip {{ $t->status === 'answered' ? 'bg-credit-soft text-credit-ink' : ($t->status === 'closed' ? 'bg-chip text-muted' : 'bg-accent-soft text-accent-ink') }}">{{ $t->status === 'answered' ? __('Answered') : ($t->status === 'closed' ? __('Closed') : __('Waiting for Fida')) }}</span>
                </button>
            @empty
                <div class="px-4 py-8 text-center text-muted text-[13px]">{{ __('No request yet.') }}</div>
            @endforelse
        </div>
    </div>
    <div class="lg:col-span-2 space-y-3">
        @if ($ticket)
            <div class="card px-4 py-3 font-extrabold">{{ $ticket->subject }} <span class="text-muted num text-[12.5px]">{{ $ticket->number }}</span></div>
            @foreach ($ticket->messages as $m)
                <div class="flex {{ $m->side === 'client' ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-[85%] rounded-[14px] px-4 py-3 {{ $m->side === 'client' ? 'bg-brand text-white' : 'card' }}">
                        <div class="text-[12px] font-bold {{ $m->side === 'client' ? 'text-white/80' : 'text-muted' }}">{{ $m->side === 'support' ? __('Fida support').' · '.$m->author : $m->author }} · <span class="num" dir="ltr">{{ $m->created_at?->cal(true) }}</span></div>
                        <div class="mt-1 text-[14px] whitespace-pre-line">{{ $m->body }}</div>
                    </div>
                </div>
            @endforeach
            <form wire:submit="send" class="card p-3 flex gap-2 items-end">
                <textarea wire:model="reply" rows="2" class="input h-auto py-2 flex-1" placeholder="{{ __('Write…') }}"></textarea>
                <button class="btn-brand">{!! icon('send', 'w-4 h-4') !!}</button>
            </form>
        @else
            <div class="card p-10 text-center text-muted">{{ __('Questions, problems or ideas: write to Fida support. The answer comes here.') }}</div>
        @endif
    </div>
    <x-admin.modal show="showForm" :title="__('Ask for help')">
        <form wire:submit="create" class="space-y-3">
            <div><label class="field-label">{{ __('Subject') }}</label><input wire:model="subject" class="input">@error('subject')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="field-label">{{ __('What happened?') }}</label><textarea wire:model="body" rows="5" class="input h-auto py-2"></textarea>@error('body')<p class="error">{{ $message }}</p>@enderror</div>
            <label class="flex items-center gap-2 text-[13.5px]"><input type="checkbox" wire:model="urgent" class="w-4 h-4"> {{ __('Urgent: we cannot work') }}</label>
            <button class="btn-brand w-full">{{ __('Send') }}</button>
        </form>
    </x-admin.modal>
</div>
