<?php

namespace App\Livewire\Tenant\Accounts;

use App\Models\Account;
use App\Support\Countries;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Form extends Component
{
    public ?Account $account = null;

    public string $name = '';

    public string $type = 'customer';

    public ?string $number = null;

    public ?string $whatsapp = null;

    public ?string $address = null;

    public ?string $notes = null;

    public bool $is_active = true;

    public function mount(?Account $account = null): void
    {
        if ($account?->exists) {
            abort_if($account->is_system, 403);
            $this->account = $account;
            $this->fill($account->only(['name', 'type', 'address', 'notes', 'is_active']));
            $this->number = (string) $account->number;
            // one number: WhatsApp (older accounts may only have a phone)
            $this->whatsapp = $account->whatsapp ?: $account->phone;
        } else {
            $this->type = in_array(request('type'), ['customer', 'saraf', 'bank', 'expense', 'income'], true) ? request('type') : 'customer';
            $this->number = (string) $this->nextNumber();
        }
    }

    private function nextNumber(): int
    {
        // Numbers below 900000 are for people; 900001+ are Atlas's own internal accounts.
        return (int) Account::query()->where('number', '<', 900000)->max('number') + 1;
    }

    /** The country new numbers start with: the one of the company's own phone, else Afghanistan. */
    private function defaultCountry(): string
    {
        return Countries::isoFor(setting('company_phone')) ?? 'af';
    }

    public function save()
    {
        $this->whatsapp = Countries::normalize($this->whatsapp, Countries::LIST[$this->defaultCountry()][0]);
        $data = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(['customer', 'saraf', 'bank', 'expense', 'income'])],
            'number' => ['required', 'integer', 'min:2', 'max:899999', Rule::unique('accounts', 'number')->ignore($this->account?->id)],
            'whatsapp' => ['nullable', 'string', 'regex:/^\+\d{8,15}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ]);
        // the same number is the phone, so search by phone keeps working
        $data['phone'] = $data['whatsapp'];

        if ($this->account) {
            $this->account->update($data);
            activity('accounts')->performedOn($this->account)->log('updated');
            $account = $this->account;
        } else {
            $account = Account::query()->create($data + ['created_by' => auth()->id()]);
            activity('accounts')->performedOn($account)->log('created');
        }

        session()->flash('ok', __('Account saved.'));

        return $this->redirectRoute('accounts.show', $account, navigate: true);
    }

    public function render()
    {
        return view('livewire.tenant.accounts.form', ['defaultCountry' => $this->defaultCountry()])
            ->title($this->account ? __('Edit account') : __('New account'))
            ->layoutData(['back' => $this->account ? route('accounts.show', $this->account) : route('accounts.index')]);
    }
}
