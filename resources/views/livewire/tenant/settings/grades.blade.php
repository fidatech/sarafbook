<div class="max-w-[760px] space-y-3">
    <x-settings-tabs />
    <p class="text-[13px] text-muted">{{ __('Grades sort your accounts into groups (for example good, normal, risky). Filter the account list and reports by grade.') }}</p>
    <div class="card overflow-hidden">
        @foreach ($grades as $g)
            <div class="flex items-center gap-3 px-4 py-3 border-b border-divider last:border-b-0 {{ $g->is_active ? '' : 'opacity-55' }}" wire:key="g-{{ $g->id }}">
                <span class="min-w-10 h-10 px-2 rounded-xl bg-accent-soft text-accent-ink font-extrabold flex items-center justify-center">{{ $g->code }}</span>
                <div class="flex-1 min-w-0">
                    <div class="font-bold text-[14px]">{{ $g->{'name_'.app()->getLocale()} ?: ($g->name_en ?: $g->name_ps) }}</div>
                    <div class="text-[12px] text-muted">{{ __(':n accounts', ['n' => $g->accounts_count]) }}</div>
                </div>
                <button type="button" wire:click="edit({{ $g->id }})" class="btn-ghost btn-sm">{!! icon('edit', 'w-4 h-4') !!}</button>
                <button type="button" wire:click="remove({{ $g->id }})" @if (! $g->accounts_count) wire:confirm="{{ __('Delete this grade?') }}" @endif class="btn-ghost btn-sm">{{ $g->accounts_count ? ($g->is_active ? __('Hide') : __('Show')) : __('Delete') }}</button>
            </div>
        @endforeach
    </div>
    @if ($editing !== null)
        <form wire:submit="save" class="card p-4 space-y-3">
            <div class="font-extrabold">{{ $editing ? __('Edit grade') : __('New grade') }}</div>
            <div class="grid grid-cols-4 gap-2">
                <div><label class="field-label">{{ __('Code') }}</label><input wire:model="code" class="input text-center font-bold">@error('code')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="field-label">پښتو</label><input wire:model="name_ps" class="input"></div>
                <div><label class="field-label">دری</label><input wire:model="name_fa" class="input"></div>
                <div><label class="field-label">English</label><input wire:model="name_en" class="input" dir="ltr"></div>
            </div>
            <div class="flex gap-2"><button class="btn-brand">{{ __('Save') }}</button><button type="button" wire:click="$set('editing', null)" class="btn-ghost">{{ __('Cancel') }}</button></div>
        </form>
    @else
        <button type="button" wire:click="edit" class="btn-ghost">{!! icon('plus', 'w-4 h-4') !!} {{ __('New grade') }}</button>
    @endif
</div>
