@php $sub = $direction === 'out' ? __('The customer pays here; your partner saraf pays the receiver there.') : __('It waits in "To pay" until you pay the receiver. Nothing changes in the balances before that.'); @endphp
<div class="max-w-[980px]">
    <x-form-card :title="__('New hawala')" icon="paper-plane" :save-label="__('Save hawala')" :cancel="route('hawalas.index')"
                 :subtitle="$sub">
        <x-slot:tools>
            <div class="seg">
                <button type="button" wire:click="$set('direction', 'out')" class="seg-item" aria-pressed="{{ $direction === 'out' ? 'true' : 'false' }}">{{ __('Send (outgoing)') }}</button>
                <button type="button" wire:click="$set('direction', 'in')" class="seg-item" aria-pressed="{{ $direction === 'in' ? 'true' : 'false' }}">{{ __('Receive (incoming)') }}</button>
            </div>
        </x-slot:tools>

        <div class="form-legend"><span class="icon-soft">{!! fa('money-bill-transfer') !!}</span><div><h2>{{ __('Money') }}</h2><p>{{ __('Who pays it at the other end, how much, and your commission.') }}</p></div></div>
        <div wire:key="p-{{ $partnerId ?? 'none' }}" class="sm:col-span-2">
            <x-account-picker wire:model.live="partnerId" :selected="$partner" types="saraf,bank,customer" :label="$direction === 'out' ? __('Partner saraf who pays it') : __('Partner saraf who sent it')" />
            @error('partnerId')<p class="error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="sm:col-span-2"><x-currency-picker :currencies="$currencies" :selected="$currencyId" live /></div>
        <x-field :label="__('Amount')" for="hamount" error="amount" required>
            <input id="hamount" x-data x-amount wire:model.live.debounce.450ms="amount" class="input amount-input num" placeholder="0">
        </x-field>
        <x-field :label="__('Commission')" for="hcomm">
            <input id="hcomm" x-data x-amount wire:model.live.debounce.450ms="commission" class="input amount-input num" placeholder="0">
        </x-field>
        @if ($direction === 'out')
            <x-field :label="__('Paid by the customer')">
                <div class="seg">
                    <button type="button" wire:click="$set('funding', 'cash')" class="seg-item" aria-pressed="{{ $funding === 'cash' ? 'true' : 'false' }}">{{ __('In cash') }}</button>
                    <button type="button" wire:click="$set('funding', 'account')" class="seg-item" aria-pressed="{{ $funding === 'account' ? 'true' : 'false' }}">{{ __('From account') }}</button>
                </div>
            </x-field>
            <div class="rounded-[10px] bg-[#F3F6F7] border border-line px-4 flex items-center justify-between text-[13.5px] min-h-[40px] self-end">
                <span class="text-muted font-semibold">{{ __('Customer pays in total') }}</span>
                <span class="num font-extrabold">{{ money($total) }} {{ $cur?->code }}</span>
            </div>
            @if ($funding === 'account')
                <div wire:key="c-{{ $customerId ?? 'none' }}" class="sm:col-span-2">
                    <x-account-picker wire:model.live="customerId" :selected="$customer" :label="__('Customer account')" />
                    @error('customerId')<p class="error" role="alert">{{ $message }}</p>@enderror
                </div>
            @endif
        @endif

        <div class="form-legend border-t border-divider pt-4 mt-1"><span class="icon-soft">{!! fa('id-card') !!}</span><div><h2>{{ __('Sender and receiver') }}</h2><p>{{ __('Shown on the slip and in the WhatsApp message.') }}</p></div></div>
        <x-field :label="__('Hawala number')" for="hnum"><input id="hnum" wire:model="number" class="input num" dir="ltr"></x-field>
        <x-field :label="__('Destination')" for="hdest"><input id="hdest" wire:model="destination" class="input"></x-field>
        <x-field :label="__('Sender')" for="hsn"><input id="hsn" wire:model="sender_name" class="input"></x-field>
        <x-field :label="__('Sender phone')" for="hsp"><input id="hsp" wire:model="sender_phone" type="tel" class="input num" dir="ltr"></x-field>
        <x-field :label="__('Receiver')" for="hrn" error="receiver_name"><input id="hrn" wire:model="receiver_name" class="input"></x-field>
        <x-field :label="__('Receiver phone')" for="hrp"><input id="hrp" wire:model="receiver_phone" type="tel" class="input num" dir="ltr"></x-field>
        <x-field :label="__('Notes')" for="hnotes" wide><input id="hnotes" wire:model="notes" class="input"></x-field>
    </x-form-card>
</div>
