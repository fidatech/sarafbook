<form wire:submit="save" class="max-w-[860px] space-y-4">
    <div class="card p-5 space-y-4">
        <div class="font-extrabold">{{ __('Client') }}</div>
        <div class="grid sm:grid-cols-2 gap-3">
            <div><label class="field-label">{{ __('Short id (letters and digits)') }}</label><input wire:model.live.debounce.400ms="id" class="input num" dir="ltr" placeholder="kochai">@error('id')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="field-label">{{ __('Company name') }}</label><input wire:model="name" class="input">@error('name')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="field-label">{{ __('Domain') }}</label><input x-latin wire:model="domain" class="input num" dir="ltr" placeholder="kochai.atlas.af">@error('domain')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="field-label">{{ __('Province') }}</label><input wire:model="province" class="input"></div>
            <div><label class="field-label">{{ __('Reseller') }}</label>
                <select wire:model="sellerId" class="select"><option value="">{{ __('Sold by us') }}</option>@foreach ($sellers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
            </div>
            <div><label class="field-label">{{ __('Default language') }}</label>
                <select wire:model="locale" class="select">@foreach (\App\Http\Middleware\SetLocale::LOCALES as $c => $l)<option value="{{ $c }}">{{ $l }}</option>@endforeach</select>
            </div>
        </div>
    </div>
    <div class="card p-5 space-y-4">
        <div class="font-extrabold">{{ __('Subscription') }}</div>
        <div class="grid sm:grid-cols-2 gap-3">
            <div><label class="field-label">{{ __('Plan') }}</label>
                <select wire:model="planId" class="select"><option value="">—</option>@foreach ($plans as $p)<option value="{{ $p->id }}">{{ $p->name }} · {{ money($p->price) }} {{ $p->currency }}/{{ __('per.'.$p->period) }}</option>@endforeach</select>
            </div>
            <div><label class="field-label">{{ __('Trial days') }}</label><input wire:model="trialDays" type="number" class="input num" dir="ltr"></div>
        </div>
    </div>
    <div class="card p-5 space-y-4">
        <div class="font-extrabold">{{ __('Owner user') }}</div>
        <div class="grid sm:grid-cols-2 gap-3">
            <div><label class="field-label">{{ __('Name') }}</label><input wire:model="ownerName" class="input">@error('ownerName')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="field-label">{{ __('Email') }}</label><input x-latin wire:model="ownerEmail" type="email" class="input" dir="ltr">@error('ownerEmail')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="field-label">{{ __('Phone / WhatsApp') }}</label><input x-latin wire:model="ownerPhone" class="input num" dir="ltr" placeholder="+93 7XX XXX XXX"></div>
            <div><label class="field-label">{{ __('Password') }}</label><input x-latin wire:model="ownerPassword" class="input" dir="ltr">@error('ownerPassword')<p class="error">{{ $message }}</p>@enderror</div>
        </div>
        <p class="text-[12.5px] text-muted">{{ __('For an existing client of the old system, create the client and then import their SQL file: the import replaces the data and brings their own users and passwords.') }}</p>
    </div>
    <button class="btn-brand" wire:loading.attr="disabled">{!! icon('check') !!} {{ __('Create client') }}</button>
</form>
