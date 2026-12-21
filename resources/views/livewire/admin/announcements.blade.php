@php $tones = ['info' => 'bg-brand-soft text-brand', 'warning' => 'bg-accent-soft text-accent-ink', 'danger' => 'bg-debit-soft text-debit-ink']; @endphp
<div class="space-y-4">
    <x-slot:actions><button type="button" wire:click="new" class="btn-brand btn-sm h-10">{!! icon('plus', 'w-4 h-4') !!} {{ __('New announcement') }}</button></x-slot:actions>
    <p class="text-[13.5px] text-muted">{{ __('Shown at the top of the client app, to every client or to one, between the dates you choose. Use it for new features, maintenance or payment reminders.') }}</p>
    <div class="grid lg:grid-cols-2 gap-3">
        @forelse ($rows as $a)
            @php $live = $a->is_active && (! $a->starts_on || $a->starts_on->lte(today())) && (! $a->ends_on || $a->ends_on->gte(today())); @endphp
            <div class="card p-4 space-y-2 {{ $live ? '' : 'opacity-60' }}">
                <div class="flex items-start gap-2">
                    <span class="chip {{ $tones[$a->level] }}">{{ __('level.'.$a->level) }}</span>
                    <span class="chip {{ $live ? 'bg-credit-soft text-credit-ink' : 'bg-chip text-muted' }}">{{ $live ? __('Showing now') : __('Not showing') }}</span>
                    <span class="flex-1"></span>
                    <button type="button" wire:click="edit({{ $a->id }})" class="btn-ghost btn-sm">{!! icon('edit', 'w-4 h-4') !!}</button>
                    <button type="button" wire:click="remove({{ $a->id }})" wire:confirm="{{ __('Delete this announcement?') }}" class="btn-ghost btn-sm">{!! icon('trash', 'w-4 h-4') !!}</button>
                </div>
                <div class="font-extrabold">{{ $a->title }}</div>
                <p class="text-[13.5px] whitespace-pre-line">{{ $a->body }}</p>
                <div class="text-[12px] text-muted">{{ $a->tenant?->name ?? __('Every client') }} · <span class="num" dir="ltr">{{ $a->starts_on?->format('Y-m-d') ?? '…' }} → {{ $a->ends_on?->format('Y-m-d') ?? '…' }}</span></div>
            </div>
        @empty
            <div class="card p-10 text-center text-muted lg:col-span-2">{{ __('No announcement yet.') }}</div>
        @endforelse
    </div>
    <x-admin.modal show="showForm" :title="$editing ? __('Edit announcement') : __('New announcement')">
        <form wire:submit="save" class="space-y-3">
            <div><label class="field-label">{{ __('Title') }}</label><input wire:model="title" class="input">@error('title')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="field-label">{{ __('Text') }}</label><textarea wire:model="body" rows="4" class="input h-auto py-2"></textarea>@error('body')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="field-label">{{ __('Kind') }}</label><select wire:model="level" class="select">@foreach (['info', 'warning', 'danger'] as $l)<option value="{{ $l }}">{{ __('level.'.$l) }}</option>@endforeach</select></div>
                <div><label class="field-label">{{ __('To') }}</label><select wire:model="tenantId" class="select"><option value="">{{ __('Every client') }}</option>@foreach ($tenants as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></div>
                <div><label class="field-label">{{ __('From') }}</label><input type="date" wire:model="startsOn" class="input num" dir="ltr"></div>
                <div><label class="field-label">{{ __('Until') }}</label><input type="date" wire:model="endsOn" class="input num" dir="ltr">@error('endsOn')<p class="error">{{ $message }}</p>@enderror</div>
            </div>
            <label class="flex items-center gap-2 text-[13.5px]"><input type="checkbox" wire:model="isActive" class="w-4 h-4"> {{ __('Active') }}</label>
            <button class="btn-brand w-full">{{ __('Save') }}</button>
        </form>
    </x-admin.modal>
</div>
