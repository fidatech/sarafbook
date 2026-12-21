<?php

namespace App\Livewire\Tenant\Settings;

use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity as Log;

/**
 * The audit log: who did what and when. Sign-ins, settings, users and rates, and every transaction that was
 * added, changed, deleted or restored, with its number, account and amount.
 */
class Activity extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $log = '';

    #[Url(except: '')]
    public string $user = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    #[Url(except: '')]
    public string $q = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $day = function (string $d, bool $end): ?Carbon {
            try {
                return $d === '' ? null : ($end ? Carbon::parse($d)->endOfDay() : Carbon::parse($d)->startOfDay());
            } catch (\Throwable) {
                return null;
            }
        };
        $q = trim($this->q);

        return view('livewire.tenant.settings.activity', [
            'items' => Log::query()->with('causer')
                ->when($this->log !== '', fn ($w) => $w->where('log_name', $this->log))
                ->when($this->user !== '', fn ($w) => $w->where('causer_id', (int) $this->user))
                ->when($day($this->from, false), fn ($w, $d) => $w->where('created_at', '>=', $d))
                ->when($day($this->to, true), fn ($w, $d) => $w->where('created_at', '<=', $d))
                ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('properties', 'like', "%{$q}%")->orWhere('description', 'like', "%{$q}%")))
                ->latest('id')->paginate(50),
            'logs' => Log::query()->distinct()->pluck('log_name'),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ])->title(__('Audit log'))->layoutData(['back' => route('administration')]);
    }
}
