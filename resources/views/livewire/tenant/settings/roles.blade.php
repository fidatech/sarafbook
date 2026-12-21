<div class="max-w-[1000px]">
    <x-settings-tabs />
    <div class="grid lg:grid-cols-[260px_1fr] gap-4 items-start">
        <div class="space-y-2">
            <div class="card overflow-hidden">
                @foreach ($roles as $r)
                    <button type="button" wire:click="select({{ $r->id }})" @disabled($r->name === 'Owner')
                            class="w-full flex items-center justify-between px-4 py-3 border-b border-divider last:border-b-0 text-start {{ $roleId === $r->id ? 'bg-brand-soft text-brand font-extrabold' : 'font-semibold' }} disabled:opacity-70">
                        <span>{{ __($r->name) }}</span>
                        <span class="text-[12px] text-muted">{{ $r->name === 'Owner' ? __('everything') : __(':n users', ['n' => $r->users_count]) }}</span>
                    </button>
                @endforeach
            </div>
            <form wire:submit="create" class="flex gap-2">
                <input wire:model="newRole" class="input h-10" placeholder="{{ __('New role name') }}">
                <button class="btn-ghost h-10">{!! icon('plus', 'w-4 h-4') !!}</button>
            </form>
            @error('newRole')<p class="error">{{ $message }}</p>@enderror
        </div>
        @if ($role)
            <form wire:submit="save" class="card p-4 space-y-4">
                <div class="flex items-center justify-between">
                    <div class="font-extrabold text-[16px]">{{ __($role->name) }}</div>
                    @unless (in_array($role->name, ['Owner', 'Manager', 'Cashier', 'Viewer'], true))
                        <button type="button" wire:click="delete" wire:confirm="{{ __('Delete this role?') }}" class="btn-ghost btn-sm text-debit">{!! icon('trash', 'w-4 h-4') !!}</button>
                    @endunless
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    @foreach ($groups as $group => $perms)
                        <fieldset class="rounded-[14px] border border-line p-3">
                            <legend class="px-1 text-[12.5px] font-bold text-muted">{{ __('perm.'.$group) }}</legend>
                            @foreach ($perms as $p)
                                <label class="flex items-center gap-2 py-1 text-[14px]"><input type="checkbox" value="{{ $p }}" wire:model="perms" class="w-4 h-4 accent-brand"> {{ __('perm.'.$p) }}</label>
                            @endforeach
                        </fieldset>
                    @endforeach
                </div>
                <button class="btn-brand">{!! icon('check') !!} {{ __('Save') }}</button>
            </form>
        @endif
    </div>
</div>
