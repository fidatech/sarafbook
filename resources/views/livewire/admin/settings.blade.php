<form wire:submit="save" class="grid lg:grid-cols-2 gap-4 items-start max-w-[1100px]">
    <section class="card p-5 space-y-3">
        <div class="font-extrabold">{{ __('Our company (on invoices and receipts)') }}</div>
        <div><label class="field-label">{{ __('Name') }}</label><input wire:model="s.company_name" class="input">@error('s.company_name')<p class="error">{{ $message }}</p>@enderror</div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="field-label">{{ __('Phone') }}</label><input x-latin wire:model="s.company_phone" class="input num" dir="ltr"></div>
            <div><label class="field-label">{{ __('Email') }}</label><input x-latin wire:model="s.company_email" class="input" dir="ltr">@error('s.company_email')<p class="error">{{ $message }}</p>@enderror</div>
        </div>
        <div><label class="field-label">{{ __('Address') }}</label><input wire:model="s.company_address" class="input"></div>
        <div><label class="field-label">{{ __('How to pay us (bank, HesabPay…)') }}</label><textarea wire:model="s.bank_details" rows="3" class="input h-auto py-2"></textarea></div>
        <div><label class="field-label">{{ __('Note at the bottom of invoices') }}</label><input wire:model="s.invoice_note" class="input"></div>
    </section>
    <section class="card p-5 space-y-3">
        <div class="font-extrabold">{{ __('Service') }}</div>
        <div><label class="field-label">{{ __('Support WhatsApp (shown to clients)') }}</label><input x-latin wire:model="s.support_whatsapp" class="input num" dir="ltr"></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="field-label">{{ __('Trial days for new sign-ups') }}</label><input wire:model="s.trial_days" type="number" class="input num" dir="ltr"></div>
            <div><label class="field-label">{{ __('Invoice due after (days)') }}</label><input wire:model="s.invoice_due_days" type="number" class="input num" dir="ltr"></div>
            <div><label class="field-label">{{ __('"Ends soon" warning (days)') }}</label><input wire:model="s.renewal_warning_days" type="number" class="input num" dir="ltr"></div>
            <div><label class="field-label">{{ __('Nightly backups kept per client') }}</label><input wire:model="s.backup_keep" type="number" class="input num" dir="ltr"></div>
        </div>
        <button class="btn-brand">{!! icon('check', 'w-4 h-4') !!} {{ __('Save') }}</button>
    </section>
</form>
