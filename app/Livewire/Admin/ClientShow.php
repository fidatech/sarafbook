<?php

namespace App\Livewire\Admin;

use App\Models\Central\AdminLog;
use App\Models\Central\Payment;
use App\Models\Central\Seller;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\Central\Backups;
use App\Services\Central\Billing;
use App\Services\Central\ClientEraser;
use App\Support\Central\Staff;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

/** One client: overview and contact, subscription and money, domains, imports, backups, support. */
#[Layout('layouts::admin')]
class ClientShow extends Component
{
    public Tenant $tenant;

    #[Url(except: 'overview')]
    public string $tab = 'overview';

    // details
    public bool $editing = false;

    public string $name = '';

    public string $ownerName = '';

    public string $ownerPhone = '';

    public string $ownerEmail = '';

    public string $province = '';

    public ?string $sellerId = null;

    public string $notes = '';

    // subscription
    public string $status = 'trial';

    public ?string $planId = null;

    public string $endsAt = '';

    // invoice / payment dialogs
    public bool $showInvoice = false;

    public bool $showPayment = false;

    public ?string $invPlan = null;

    public int $invMonths = 12;

    public string $invPrice = '';

    public string $invNote = '';

    public string $payAmount = '';

    public string $payMethod = 'cash';

    public string $payReference = '';

    public string $payDate = '';

    public ?string $payInvoice = null;

    public int $payMonths = 12;

    public string $payNote = '';

    public bool $payBySeller = false;

    public string $newDomain = '';

    // a new password for one of the client's users
    public bool $showPassword = false;

    public ?int $passwordUserId = null;

    public string $passwordUser = '';

    public string $newPassword = '';

    // wipe the data a client entered while trying the system
    public bool $showWipe = false;

    public string $wipeConfirm = '';

    public bool $wipeAccounts = false;

    // delete the client for good
    public bool $showDelete = false;

    public string $deleteConfirm = '';

    public function mount(Tenant $tenant): void
    {
        $this->tenant = $tenant;
        $this->fillDetails();
        $s = $tenant->subscription;
        $this->status = $s?->status ?? 'trial';
        $this->planId = $s?->plan_id ? (string) $s->plan_id : null;
        $this->endsAt = $s?->until()?->format('Y-m-d') ?? now()->addMonth()->format('Y-m-d');
        $this->payDate = now()->toDateString();
        $this->invPlan = $this->planId;
        $this->invPrice = $s?->plan ? (string) $s->plan->price : '';
        $this->invMonths = $s?->plan?->period === 'month' ? 1 : 12;
    }

    private function fillDetails(): void
    {
        $t = $this->tenant;
        $this->name = (string) $t->name;
        $this->ownerName = (string) $t->owner_name;
        $this->ownerPhone = (string) ($t->owner_phone ?? $t->phone);
        $this->ownerEmail = (string) $t->owner_email;
        $this->province = (string) $t->province;
        $this->sellerId = $t->seller_id ? (string) $t->seller_id : null;
        $this->notes = (string) $t->notes;
    }

    private function must(string $ability): void
    {
        abort_unless(Staff::allows(auth()->user(), $ability), 403);
    }

    private function forget(): void
    {
        Cache::forget("tenant:{$this->tenant->id}:subscription");
        $this->tenant->unsetRelation('subscription');
    }

    public function saveDetails(): void
    {
        $this->must('clients.manage');
        $this->validate([
            'name' => 'required|string|max:150', 'ownerName' => 'nullable|string|max:150', 'ownerPhone' => 'nullable|string|max:40',
            'ownerEmail' => 'nullable|email|max:190', 'province' => 'nullable|string|max:100', 'sellerId' => 'nullable|exists:sellers,id', 'notes' => 'nullable|string|max:5000',
        ]);
        $this->tenant->forceFill([
            'name' => $this->name, 'owner_name' => $this->ownerName ?: null, 'owner_phone' => $this->ownerPhone ?: null,
            'owner_email' => $this->ownerEmail ?: null, 'province' => $this->province ?: null, 'seller_id' => $this->sellerId ?: null, 'notes' => $this->notes ?: null,
        ])->save();
        AdminLog::record('client.updated', $this->name, $this->tenant->id);
        $this->editing = false;
        $this->dispatch('toast', message: __('Saved.'));
    }

    public function saveNotes(): void
    {
        $this->must('clients.view');
        $this->validate(['notes' => 'nullable|string|max:5000']);
        $this->tenant->forceFill(['notes' => $this->notes ?: null])->save();
        $this->dispatch('toast', message: __('Saved.'));
    }

    public function setReview(string $review): void
    {
        $this->must('clients.manage');
        abort_unless(in_array($review, ['contacted', 'rejected'], true), 422);
        $this->tenant->forceFill(['review' => $review])->save();
        AdminLog::record('signup.'.$review, null, $this->tenant->id);
        $this->dispatch('toast', message: __('Saved.'));
    }

    public function toggleSuspend(): void
    {
        $this->must('clients.manage');
        $new = $this->tenant->status === 'suspended' ? 'active' : 'suspended';
        $this->tenant->forceFill(['status' => $new])->save();
        Cache::forget("tenant:{$this->tenant->id}:status");
        AdminLog::record($new === 'suspended' ? 'client.suspended' : 'client.activated', null, $this->tenant->id);
        $this->dispatch('toast', message: $new === 'suspended' ? __('The client is suspended: its users cannot work until you activate it.') : __('The client is active again.'));
    }

    public function saveSubscription(): void
    {
        $this->must('billing.manage');
        $this->validate(['status' => 'required|in:trial,active,expired,cancelled', 'planId' => 'nullable|exists:plans,id', 'endsAt' => 'required|date']);
        $s = $this->tenant->subscription()->first() ?? new Subscription(['tenant_id' => $this->tenant->id, 'starts_at' => now()]);
        $s->fill(['status' => $this->status, 'plan_id' => $this->planId ?: null]);
        $end = Carbon::parse($this->endsAt)->endOfDay();
        $this->status === 'trial' ? $s->trial_ends_at = $end : $s->ends_at = $end;
        $s->save();
        AdminLog::record('subscription.changed', $this->status.' → '.$end->toDateString(), $this->tenant->id);
        $this->forget();
        $this->dispatch('toast', message: __('Saved.'));
    }

    public function updatedInvPlan(): void
    {
        if ($p = Plan::query()->find($this->invPlan)) {
            $this->invPrice = (string) $p->price;
            $this->invMonths = $p->period === 'month' ? 1 : 12;
        }
    }

    public function createInvoice(Billing $billing): void
    {
        $this->must('billing.manage');
        $this->validate(['invPlan' => 'nullable|exists:plans,id', 'invMonths' => 'required|integer|min:1|max:60', 'invPrice' => 'required|numeric|min:0', 'invNote' => 'nullable|string|max:500']);
        $inv = $billing->invoice($this->tenant, $this->invPlan ? (int) $this->invPlan : null, $this->invMonths, number_format((float) $this->invPrice, 2, '.', ''), $this->invNote ?: null);
        $this->showInvoice = false;
        $this->payInvoice = (string) $inv->id;
        $this->payAmount = (string) $inv->total;
        $this->dispatch('toast', message: __('Invoice :n created.', ['n' => $inv->number]));
    }

    public function openPayment(?int $invoiceId = null): void
    {
        $this->payInvoice = $invoiceId ? (string) $invoiceId : null;
        if ($invoiceId && ($inv = $this->tenant->invoices()->find($invoiceId))) {
            $this->payAmount = bcsub((string) $inv->total, $inv->paidAmount(), 2);
            $this->payMonths = (int) $inv->months;
        }
        $this->payBySeller = false;
        $this->showPayment = true;
    }

    public function recordPayment(Billing $billing): void
    {
        $this->must('billing.manage');
        $this->validate([
            'payAmount' => 'required|numeric|min:0.01', 'payMethod' => ['required', Rule::in(array_keys(Payment::METHODS))], 'payDate' => 'required|date',
            'payInvoice' => 'nullable|exists:invoices,id', 'payMonths' => 'required|integer|min:0|max:60', 'payReference' => 'nullable|string|max:120', 'payNote' => 'nullable|string|max:500',
        ]);
        $p = $billing->pay($this->tenant, number_format((float) $this->payAmount, 2, '.', ''), $this->payMethod, $this->payDate,
            $this->payInvoice ? (int) $this->payInvoice : null, $this->payInvoice ? 0 : $this->payMonths, $this->payReference ?: null, $this->payNote ?: null, $this->payBySeller);
        $this->reset('payAmount', 'payReference', 'payNote', 'payInvoice', 'showPayment');
        $this->forget();
        $s = $this->tenant->subscription()->first();
        $this->status = $s->status;
        $this->endsAt = $s->until()?->format('Y-m-d') ?? $this->endsAt;
        $this->dispatch('toast', message: __('Payment :n recorded.', ['n' => $p->number]));
    }

    public function cancelPayment(int $id, Billing $billing): void
    {
        $this->must('billing.manage');
        $billing->cancel($this->tenant->payments()->whereNull('cancelled_at')->findOrFail($id));
        $this->forget();
        $this->dispatch('toast', message: __('Payment cancelled.'));
    }

    public function cancelInvoice(int $id): void
    {
        $this->must('billing.manage');
        $inv = $this->tenant->invoices()->where('status', 'unpaid')->findOrFail($id);
        $inv->update(['status' => 'cancelled']);
        AdminLog::record('invoice.cancelled', $inv->number, $this->tenant->id);
    }

    public function addDomain(): void
    {
        $this->must('clients.manage');
        $this->validate(['newDomain' => ['required', 'string', 'max:190', 'regex:/^[a-z0-9.-]+\.[a-z]{2,}$/i', Rule::unique('domains', 'domain')]]);
        $this->tenant->domains()->create(['domain' => strtolower(trim($this->newDomain))]);
        AdminLog::record('domain.added', $this->newDomain, $this->tenant->id);
        $this->newDomain = '';
    }

    public function removeDomain(int $id): void
    {
        $this->must('clients.manage');
        if ($this->tenant->domains()->count() > 1) {
            $d = $this->tenant->domains()->findOrFail($id);
            AdminLog::record('domain.removed', $d->domain, $this->tenant->id);
            $d->delete();
        }
    }

    public function askPassword(int $userId): void
    {
        $this->must('clients.manage');
        $user = $this->tenant->run(fn () => DB::table('users')->where('id', $userId)->first(['id', 'name', 'email']));
        abort_unless($user, 404);
        $this->resetErrorBag();
        $this->passwordUserId = (int) $user->id;
        $this->passwordUser = $user->name.' · '.$user->email;
        $this->newPassword = '';
        $this->showPassword = true;
    }

    /** Set a new password for one user of the client. He is signed out everywhere and signs in with the new one. */
    public function savePassword(): void
    {
        $this->must('clients.manage');
        $this->resetErrorBag();
        $this->validate(['newPassword' => ['required', 'string', 'min:8', 'max:100']], [], ['newPassword' => __('New password')]);
        $id = $this->passwordUserId;
        $email = $this->tenant->run(function () use ($id) {
            $user = DB::table('users')->where('id', $id)->first(['id', 'email']);
            if (! $user) {
                return null;
            }
            DB::table('users')->where('id', $id)->update(['password' => Hash::make($this->newPassword), 'remember_token' => Str::random(60), 'updated_at' => now()]);
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $id)->delete();
            }
            activity('settings')->withProperties(['name' => $user->email])->log('password changed by support');

            return $user->email;
        });
        if (! $email) {
            $this->addError('newPassword', __('This user no longer exists.'));

            return;
        }
        AdminLog::record('client.password', $email, $this->tenant->id);   // who and for whom; never the password
        $this->reset('showPassword', 'passwordUserId', 'passwordUser', 'newPassword');
        $this->dispatch('toast', message: __('Password changed for :email.', ['email' => $email]));
    }

    /** Empty the client's books (after a safety backup). The client's id has to be typed, so it cannot happen by a slip. */
    public function wipe(Backups $backups): void
    {
        $this->must('manage');
        $this->must('backups');
        $this->resetErrorBag();
        if (trim($this->wipeConfirm) !== (string) $this->tenant->id) {
            $this->addError('wipeConfirm', __('Type the client\'s id exactly: :id', ['id' => $this->tenant->id]));

            return;
        }
        try {
            $r = $backups->wipe($this->tenant, $this->wipeAccounts);
        } catch (Throwable $e) {
            report($e);
            $this->addError('wipeConfirm', __('Nothing was wiped: :e', ['e' => $e->getMessage()]));

            return;
        }
        $this->reset('showWipe', 'wipeConfirm', 'wipeAccounts');
        $this->dispatch('toast', message: __('Wiped :n rows. A safety backup was made first.', ['n' => number_format($r['rows'])]));
    }

    /** Delete the client with its database and everything kept about it. Only the owner, and only with the id typed. */
    public function deleteClient(ClientEraser $eraser): void
    {
        $this->must('clients.delete');
        $this->resetErrorBag();
        if (trim($this->deleteConfirm) !== (string) $this->tenant->id) {
            $this->addError('deleteConfirm', __('Type the client\'s id exactly: :id', ['id' => $this->tenant->id]));

            return;
        }
        @set_time_limit(300);
        try {
            $eraser->erase($this->tenant);
        } catch (Throwable $e) {
            report($e);
            $this->addError('deleteConfirm', __('The client was not deleted completely: :e', ['e' => $e->getMessage()]));

            return;
        }
        session()->flash('status', __(':name was deleted with all its data.', ['name' => $this->tenant->name]));
        $this->redirectRoute('admin.tenants');
    }

    public function backupNow(Backups $backups): void
    {
        $this->must('backups');
        try {
            $b = $backups->create($this->tenant);
            $this->dispatch('toast', message: __('Backup made: :size', ['size' => number_format($b->size / 1024, 0).' KB']));
        } catch (Throwable $e) {
            report($e);
            session()->flash('error', __('The backup failed: :e', ['e' => $e->getMessage()]));
        }
    }

    /** Every user of the client with his role, as plain rows. */
    private function people(): array
    {
        try {
            return $this->tenant->run(function () {
                $roles = DB::table('model_has_roles as m')->join('roles as r', 'r.id', '=', 'm.role_id')->get(['m.model_id', 'r.name'])->groupBy('model_id');

                return DB::table('users')->orderBy('id')->get(['id', 'name', 'email', 'is_active', 'last_seen_at', 'created_at'])
                    ->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'active' => (bool) $u->is_active, 'seen' => $u->last_seen_at, 'created' => $u->created_at,
                        'roles' => collect($roles[$u->id] ?? [])->pluck('name')->implode(', ')])->all();
            });
        } catch (Throwable) {
            return [];
        }
    }

    public function render()
    {
        $stats = null;
        try {
            $stats = $this->tenant->run(fn () => [
                'users' => DB::table('users')->count(),
                'accounts' => DB::table('accounts')->where('is_system', false)->count(),
                'transactions' => DB::table('transactions')->count(),
                'last' => DB::table('transactions')->max('posted_at'),
                'seen' => DB::table('users')->max('last_seen_at'),
                'people' => DB::table('users')->orderByDesc('last_seen_at')->limit(8)->get(['name', 'email', 'is_active', 'last_seen_at']),
            ]);
        } catch (Throwable) {
            // database missing or not migrated yet
        }
        $this->tenant->load('domains', 'subscription.plan', 'seller');
        $u = auth()->user();

        return view('livewire.admin.client-show', [
            'sub' => $this->tenant->subscription,
            'state' => $this->tenant->state(),
            'stats' => $stats,
            'plans' => Plan::query()->orderBy('price')->get(),
            'sellers' => Seller::query()->orderBy('name')->get(['id', 'name']),
            'invoices' => $this->tab === 'billing' ? $this->tenant->invoices()->latest('id')->get() : collect(),
            'payments' => $this->tab === 'billing' ? $this->tenant->payments()->with('user')->latest('paid_on')->latest('id')->get() : collect(),
            'openInvoices' => $this->tenant->invoices()->where('status', 'unpaid')->get(),
            'paidTotal' => (string) $this->tenant->payments()->whereNull('cancelled_at')->sum('amount'),
            'imports' => $this->tab === 'system' ? $this->tenant->imports()->latest('id')->limit(10)->get() : collect(),
            'backups' => $this->tab === 'system' ? $this->tenant->backups()->latest('id')->limit(15)->get() : collect(),
            'tickets' => $this->tab === 'support' ? $this->tenant->tickets()->latest('last_message_at')->get() : collect(),
            'people' => $this->tab === 'users' ? $this->people() : [],
            'logs' => $this->tab === 'support' ? AdminLog::query()->with('user')->where('tenant_id', $this->tenant->id)->latest('id')->limit(30)->get() : collect(),
            'can' => [
                'manage' => Staff::allows($u, 'clients.manage'), 'billing' => Staff::allows($u, 'billing.view'), 'billingManage' => Staff::allows($u, 'billing.manage'),
                'enter' => Staff::allows($u, 'enter'), 'backups' => Staff::allows($u, 'backups'), 'tickets' => Staff::allows($u, 'tickets'),
                'delete' => Staff::allows($u, 'clients.delete'),
            ],
        ])->title($this->tenant->name)->layoutData(['back' => route('admin.tenants'), 'backLabel' => __('Clients'), 'icon' => 'building']);
    }
}
