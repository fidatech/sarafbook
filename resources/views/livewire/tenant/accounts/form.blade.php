<div class="max-w-[860px]">
    <x-form-card :title="$account ? __('Edit account') : __('New account')" :subtitle="__('A customer, a saraf you work with, a bank account or a kind of expense.')" icon="user-plus"
                 :cancel="$account ? route('accounts.show', $account) : route('accounts.index')">
        <x-field :label="__('Type')" wide>
            <div class="seg">
                @foreach (['customer', 'saraf', 'bank', 'expense'] as $t)
                    <button type="button" wire:click="$set('type', '{{ $t }}')" class="seg-item" aria-pressed="{{ $type === $t ? 'true' : 'false' }}">{{ __('account.'.$t) }}</button>
                @endforeach
            </div>
        </x-field>
        <x-field :label="__('Name')" for="name" error="name" required>
            <input id="name" wire:model="name" class="input" autofocus required>
        </x-field>
        <x-field :label="__('Account number')" for="number" error="number" required>
            <input id="number" wire:model="number" inputmode="numeric" dir="ltr" class="input num font-bold">
        </x-field>
        <x-field :label="__('WhatsApp number')" for="whatsapp" error="whatsapp" :help="__('Pick the country, then type the number without the first 0.')">
            <x-phone-input model="whatsapp" id="whatsapp" :default="$defaultCountry" />
        </x-field>
        <x-field :label="__('Address')" for="address">
            <input id="address" wire:model="address" class="input">
        </x-field>
        <x-field :label="__('Notes')" for="notes" wide>
            <textarea id="notes" wire:model="notes" rows="3" class="input h-auto! py-2.5"></textarea>
        </x-field>
        @if ($account)
            <label class="sm:col-span-2 flex items-center gap-2.5 text-[13.5px] font-semibold"><input type="checkbox" wire:model="is_active" class="w-[18px] h-[18px] accent-brand"> {{ __('Account is open') }}</label>
        @endif
    </x-form-card>
</div>
