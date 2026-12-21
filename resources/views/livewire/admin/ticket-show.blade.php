<div class="grid lg:grid-cols-3 gap-4 items-start">
    <div class="lg:col-span-2 space-y-3">
        @foreach ($ticket->messages as $m)
            <div class="flex {{ $m->side === 'support' ? 'justify-end' : 'justify-start' }}">
                <div class="max-w-[85%] rounded-[14px] px-4 py-3 {{ $m->side === 'support' ? 'bg-brand text-white' : 'card' }}">
                    <div class="text-[12px] font-bold {{ $m->side === 'support' ? 'text-white/80' : 'text-muted' }}">{{ $m->author }} · <span class="num" dir="ltr">{{ $m->created_at?->format('Y-m-d H:i') }}</span></div>
                    <div class="mt-1 text-[14px] whitespace-pre-line">{{ $m->body }}</div>
                </div>
            </div>
        @endforeach
        <form wire:submit="send" class="card p-4 space-y-3">
            <textarea wire:model="reply" rows="4" class="input h-auto py-2" placeholder="{{ __('Write the answer…') }}"></textarea>
            @error('reply')<p class="error">{{ $message }}</p>@enderror
            <div class="flex items-center gap-3 flex-wrap">
                <button class="btn-brand btn-sm">{!! icon('send', 'w-4 h-4') !!} {{ __('Send answer') }}</button>
                <label class="flex items-center gap-2 text-[13.5px]"><input type="checkbox" wire:model="close" class="w-4 h-4"> {{ __('and close the ticket') }}</label>
            </div>
        </form>
    </div>
    <div class="card p-4 space-y-3 text-[13.5px]">
        <div class="flex items-center justify-between"><span class="font-extrabold">{{ __('Ticket') }} <span class="num">{{ $ticket->number }}</span></span><x-admin.state :state="$ticket->status" /></div>
        <div class="flex justify-between"><span class="text-muted">{{ __('Client') }}</span><a href="{{ route('admin.clients.show', $ticket->tenant) }}" wire:navigate class="font-bold text-brand">{{ $ticket->tenant->name }}</a></div>
        <div class="flex justify-between"><span class="text-muted">{{ __('Opened by') }}</span><span class="font-semibold">{{ $ticket->opened_by }}</span></div>
        @if ($ticket->opened_email)<div class="flex justify-between"><span class="text-muted">{{ __('Email') }}</span><span class="font-semibold" dir="ltr">{{ $ticket->opened_email }}</span></div>@endif
        <div class="flex justify-between"><span class="text-muted">{{ __('Opened') }}</span><span class="font-semibold num" dir="ltr">{{ $ticket->created_at->format('Y-m-d H:i') }}</span></div>
        <div class="flex gap-2 flex-wrap pt-2 border-t border-divider">
            @if ($ticket->status === 'closed')
                <button type="button" wire:click="setStatus('open')" class="btn-ghost btn-sm">{{ __('Reopen') }}</button>
            @else
                <button type="button" wire:click="setStatus('closed')" class="btn-ghost btn-sm">{{ __('Close') }}</button>
            @endif
            <button type="button" wire:click="setPriority('{{ $ticket->priority === 'urgent' ? 'normal' : 'urgent' }}')" class="btn-ghost btn-sm {{ $ticket->priority === 'urgent' ? '' : 'text-debit' }}">{{ $ticket->priority === 'urgent' ? __('Not urgent') : __('Mark urgent') }}</button>
        </div>
    </div>
</div>
