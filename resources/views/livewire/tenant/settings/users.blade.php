<div class="max-w-[860px] space-y-3">
    <x-settings-tabs />
    <x-slot:actions>
        <button type="button" wire:click="edit" class="btn-brand h-10">{!! icon('plus') !!} <span class="hidden sm:inline">{{ __('New user') }}</span></button>
    </x-slot:actions>
    @if ($editing !== null)
        <form wire:submit="save" class="card p-4 space-y-3">
            <div class="font-extrabold">{{ $editing ? __('Edit user') : __('New user') }}</div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div><label class="field-label">{{ __('Name') }}</label><input wire:model="name" class="input">@error('name')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="field-label">{{ __('Email') }}</label><input x-latin wire:model="email" type="email" class="input" dir="ltr">@error('email')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="field-label">{{ __('Phone') }}</label><input wire:model="phone" type="tel" class="input" dir="ltr"></div>
                <div><label class="field-label">{{ $editing ? __('New password (leave empty to keep)') : __('Password') }}</label><input x-latin wire:model="password" type="text" class="input" dir="ltr" autocomplete="new-password">@error('password')<p class="error">{{ $message }}</p>@enderror</div>
            </div>
            <div>
                <span class="field-label">{{ __('Role') }}</span>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($roles as $r)
                        <button type="button" wire:click="$set('role', '{{ $r }}')" class="chip h-9 px-3.5 text-[13px] {{ $role === $r ? 'bg-brand text-white' : 'bg-chip text-ink' }}">{{ __($r) }}</button>
                    @endforeach
                </div>
                @error('role')<p class="error">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-2 text-[14px]"><input type="checkbox" wire:model="is_active" class="w-4 h-4 accent-brand"> {{ __('Can sign in') }}</label>
            <div class="flex gap-2"><button class="btn-brand">{{ __('Save') }}</button><button type="button" wire:click="$set('editing', null)" class="btn-ghost">{{ __('Cancel') }}</button></div>
        </form>
    @endif
    <div class="card overflow-hidden">
        @foreach ($users as $u)
            <div class="flex items-center gap-3 px-4 py-3 border-b border-divider last:border-b-0 {{ $u->is_active ? '' : 'opacity-55' }}" wire:key="u-{{ $u->id }}">
                <span class="w-10 h-10 rounded-full bg-brand-soft text-brand font-extrabold flex items-center justify-center">{{ mb_substr($u->name, 0, 1) }}</span>
                <div class="flex-1 min-w-0">
                    <div class="font-bold text-[14px] truncate">{{ $u->name }} @unless ($u->is_active)<span class="chip bg-chip text-muted h-5 text-[11px]">{{ __('Disabled') }}</span>@endunless</div>
                    <div class="text-[12.5px] text-muted truncate" dir="ltr">{{ $u->email }}</div>
                </div>
                <span class="chip bg-chip text-ink h-7 hidden sm:inline-flex">{{ __($u->roles->first()?->name ?? '—') }}</span>
                <span class="text-[11.5px] text-muted hidden md:block w-28 text-end">{{ $u->last_seen_at ? $u->last_seen_at->diffForHumans() : '' }}</span>
                <button type="button" wire:click="edit({{ $u->id }})" class="btn-ghost btn-sm">{!! icon('edit', 'w-4 h-4') !!}</button>
            </div>
        @endforeach
    </div>
</div>
