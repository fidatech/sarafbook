<?php

namespace App\Livewire\Tenant\Accounts;

use App\Models\Account;
use App\Support\Lookups;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $grade = '';

    #[Url(except: false)]
    public bool $inactive = false;

    public function updated($field): void
    {
        $this->resetPage();
    }

    /**
     * Delete an account. Never the cash or walk-in account (or any system account). An account with a balance is
     * refused; one that has history but stands at zero is closed (hidden, its history kept); an unused one is removed.
     */
    public function delete(int $id): void
    {
        abort_unless(auth()->user()->can('accounts.delete'), 403);
        $account = Account::query()->findOrFail($id);
        if ($account->is_system || in_array($account->system_key, [Account::CASH, Account::WALK_IN], true)) {
            $this->dispatch('toast', message: __('The cash and walk-in accounts cannot be deleted.'));

            return;
        }
        $open = DB::table('account_balances')->where('account_id', $account->id)->whereRaw('credit_total <> debit_total')->exists();
        if ($open) {
            $this->dispatch('toast', message: __(':name still has a balance. Settle it to zero first.', ['name' => $account->name]));

            return;
        }
        $used = DB::table('transaction_lines')->where('account_id', $account->id)->exists()
            || DB::table('hawalas')->where('partner_account_id', $account->id)->orWhere('customer_account_id', $account->id)->exists()
            || DB::table('exchanges')->where('account_id', $account->id)->exists();
        if ($used) {
            $account->update(['is_active' => false]);
            activity('accounts')->performedOn($account)->withProperties(['name' => $account->name, 'number' => $account->number])->log('account closed');
            $this->dispatch('toast', message: __(':name has history, so it was closed: it is hidden and its statement is kept.', ['name' => $account->name]));

            return;
        }
        DB::table('account_balances')->where('account_id', $account->id)->delete();
        activity('accounts')->withProperties(['name' => $account->name, 'number' => $account->number])->log('account deleted');
        $account->delete();
        $this->dispatch('toast', message: __(':name deleted.', ['name' => $account->name]));
    }

    public function reopen(int $id): void
    {
        abort_unless(auth()->user()->can('accounts.edit'), 403);
        Account::query()->whereKey($id)->update(['is_active' => true]);
        $this->dispatch('toast', message: __('Account opened again.'));
    }

    public function render()
    {
        $q = trim(parse_amount($this->q) !== '' && ctype_digit(parse_amount($this->q)) ? parse_amount($this->q) : $this->q);

        $accounts = Account::query()
            ->with('grade')
            ->where(fn ($w) => $w->where('is_system', false)->orWhereIn('system_key', [Account::CASH, Account::WALK_IN]))
            ->where('is_active', ! $this->inactive)
            ->when($this->type !== '', fn ($w) => $w->where('type', $this->type))
            ->when($this->grade !== '', fn ($w) => $w->where('grade_id', $this->grade))
            ->when($q !== '', fn ($w) => $w->where(function ($w) use ($q) {
                if (ctype_digit($q)) {
                    $w->where('number', $q)->orWhere('phone', 'like', "%{$q}%");
                }
                $w->orWhere('name', 'like', "%{$q}%");
            }))
            ->orderByRaw('is_system desc')
            ->orderBy('name')
            ->paginate(30);

        $balances = DB::table('account_balances')->whereIn('account_id', $accounts->pluck('id'))->where('line_count', '!=', 0)
            ->get()->groupBy('account_id');
        $currencies = Lookups::currencies(false)->keyBy('id');

        return view('livewire.tenant.accounts.index', [
            'accounts' => $accounts,
            'balances' => $balances,
            'currencies' => $currencies,
            // a column for every currency that any account on this page has a balance in
            'columns' => $currencies->filter(fn ($c) => $balances->flatten(1)->contains(fn ($b) => $b->currency_id === $c->id && (string) $b->credit_total !== (string) $b->debit_total))->values(),
            'grades' => Lookups::grades(),
            'types' => ['customer', 'saraf', 'bank', 'expense', 'income'],
        ])->title(__('Accounts'));
    }
}
