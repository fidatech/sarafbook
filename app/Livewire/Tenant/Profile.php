<?php

namespace App\Livewire\Tenant;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class Profile extends Component
{
    public string $name = '';

    public ?string $phone = null;

    public string $current = '';

    public string $password = '';

    public string $password_confirmation = '';

    /** @var array<string,bool> */
    public array $notify = [];

    public function mount(): void
    {
        $u = auth()->user();
        $this->name = $u->name;
        $this->phone = $u->phone;
        foreach (User::NOTIFY_EVENTS as $e) {
            $this->notify[$e] = $u->wantsNotification($e);
        }
    }

    public function saveProfile(): void
    {
        $data = $this->validate(['name' => 'required|string|max:100', 'phone' => 'nullable|string|max:50']);
        auth()->user()->update($data);
        $this->dispatch('toast', message: __('Saved.'));
    }

    public function updatedNotify(): void
    {
        auth()->user()->update(['notify_prefs' => array_map('boolval', $this->notify)]);
        $this->dispatch('toast', message: __('Saved.'));
    }

    public function savePassword(): void
    {
        $this->validate([
            'current' => ['required', fn ($a, $v, $fail) => Hash::check($v, auth()->user()->password) ? null : $fail(__('The current password is wrong.'))],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        auth()->user()->update(['password' => $this->password]);
        activity('auth')->causedBy(auth()->user())->log('changed password');
        $this->reset('current', 'password', 'password_confirmation');
        $this->dispatch('toast', message: __('Password changed.'));
    }

    public function render()
    {
        return view('livewire.tenant.profile')->title(__('Profile'))->layoutData(['back' => route('administration')]);
    }
}
