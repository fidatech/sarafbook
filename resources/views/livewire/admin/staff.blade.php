@php
$abilityNames = ['dashboard' => __('Dashboard'), 'clients.view' => __('See clients'), 'clients.manage' => __('Add and change clients'), 'billing.view' => __('See billing'),
    'billing.manage' => __('Invoices and payments'), 'reports' => __('Income report'), 'announcements' => __('Announcements'), 'tickets' => __('Support tickets'),
    'enter' => __('Open a client as owner'), 'backups' => __('Backups'), 'health' => __('System health')];
@endphp
<div class="space-y-4">
    <x-slot:actions><button type="button" wire:click="new" class="btn-brand btn-sm h-10">{!! icon('plus', 'w-4 h-4') !!} {{ __('New member') }}</button></x-slot:actions>
    <div class="card">
        @foreach ($users as $u)
            <div class="row-link py-3 {{ $u->is_active ? '' : 'opacity-60' }}">
                <span class="w-10 h-10 rounded-full bg-brand-soft text-brand font-extrabold flex items-center justify-center shrink-0">{{ mb_substr($u->name, 0, 1) }}</span>
                <span class="flex-1 min-w-0"><span class="block font-bold">{{ $u->name }} @if ($u->id === auth()->id())<span class="text-muted text-[12px]">({{ __('you') }})</span>@endif</span><span class="block text-[12.5px] text-muted truncate" dir="ltr">{{ $u->email }}</span></span>
                <span class="chip bg-brand-soft text-brand">{{ __($roles[$u->staff_role ?: 'owner'] ?? $u->staff_role) }}</span>
                @unless ($u->is_active)<span class="chip bg-chip text-muted">{{ __('Inactive') }}</span>@endunless
                <button type="button" wire:click="edit({{ $u->id }})" class="btn-ghost btn-sm">{!! icon('edit', 'w-4 h-4') !!}</button>
            </div>
        @endforeach
    </div>
    <section class="card">
        <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('What each role may do') }}</div>
        <div class="overflow-x-auto"><table class="t">
            <thead><tr><th></th>@foreach ($roles as $r => $l)<th class="text-center">{{ __($l) }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach ($abilityNames as $k => $l)
                <tr><td>{{ $l }}</td>@foreach ($roles as $r => $_)<td class="text-center">@if (in_array('*', $abilities[$r]) || in_array($k, $abilities[$r])){!! icon('check', 'w-4 h-4 text-credit inline') !!}@else<span class="text-line">—</span>@endif</td>@endforeach</tr>
            @endforeach
            <tr><td>{{ __('Resellers, staff, settings and activity log') }}</td>@foreach ($roles as $r => $_)<td class="text-center">@if ($r === 'owner'){!! icon('check', 'w-4 h-4 text-credit inline') !!}@else<span class="text-line">—</span>@endif</td>@endforeach</tr>
            </tbody>
        </table></div>
    </section>
    <x-admin.modal show="showForm" :title="$editing ? __('Edit member') : __('New member')">
        <form wire:submit="save" class="space-y-3">
            <div><label class="field-label">{{ __('Name') }}</label><input wire:model="name" class="input">@error('name')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="field-label">{{ __('Email') }}</label><input x-latin wire:model="email" class="input" dir="ltr">@error('email')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="field-label">{{ __('Phone') }}</label><input x-latin wire:model="phone" class="input num" dir="ltr"></div>
                <div><label class="field-label">{{ __('Role') }}</label><select wire:model="role" class="select">@foreach ($roles as $r => $l)<option value="{{ $r }}">{{ __($l) }}</option>@endforeach</select>@error('role')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="field-label">{{ $editing ? __('New password (leave empty to keep)') : __('Password') }}</label><input x-latin wire:model="password" class="input" dir="ltr" autocomplete="new-password">@error('password')<p class="error">{{ $message }}</p>@enderror</div>
            </div>
            <label class="flex items-center gap-2 text-[13.5px]"><input type="checkbox" wire:model="isActive" class="w-4 h-4"> {{ __('Can sign in') }}</label>
            <button class="btn-brand w-full">{{ __('Save') }}</button>
        </form>
    </x-admin.modal>
</div>
