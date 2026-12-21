<?php

namespace App\Livewire\Tenant\Entries;

use App\Models\Account;
use App\Services\Ledger\Posting;
use App\Support\Lookups;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Livewire\Component;

/**
 * Multiple entries: many credits and debits of one date, saved together (all rows or none).
 * The rows live in the browser: adding, removing and filling them never waits for the server; only saving does.
 */
class Multi extends Component
{
    public bool $open = false;

    public string $date = '';

    public bool $cash = true;

    /** @var list<array{key:string,account:?int,side:string,amount:string,currency:?int,cash?:bool,description:string}> each row says for itself whether it goes through the till */
    public array $rows = [];

    /** @var array<int|string,string> row index => what is wrong with it */
    public array $rowErrors = [];

    public function mount(): void
    {
        $this->date = now()->toDateString();
        $this->open = request('mode') === 'multi';
    }

    public function save(Posting $posting): void
    {
        abort_unless(auth()->user()->can('transactions.create'), 403);
        $this->resetErrorBag();
        $this->rowErrors = [];
        // rows left completely empty are ignored
        $rows = array_filter($this->rows, fn ($r) => is_array($r) && (($r['account'] ?? null) || trim((string) ($r['amount'] ?? '')) !== '' || trim((string) ($r['description'] ?? '')) !== ''));
        $this->validate(['date' => ['required', 'date', 'before_or_equal:'.now()->addDay()->toDateString()]], [], ['date' => __('date')]);
        if (! $rows) {
            $this->addError('rows', __('Fill at least one row.'));

            return;
        }
        if (count($rows) > 100) {
            $this->addError('rows', __('At most :n rows at once.', ['n' => 100]));

            return;
        }
        $accounts = Account::query()->whereIn('id', array_filter(array_map(fn ($r) => (int) ($r['account'] ?? 0), $rows)))->get()->keyBy('id');
        $currencies = Lookups::currencies()->keyBy('id');
        $clean = [];
        foreach ($rows as $i => $r) {
            $problems = [];
            $amount = parse_amount((string) ($r['amount'] ?? ''));
            if (! isset($accounts[(int) ($r['account'] ?? 0)])) {
                $problems[] = __('Choose an account.');
            }
            if ($amount === '' || bccomp($amount, '0', 4) <= 0) {
                $problems[] = __('Enter an amount greater than zero.');
            }
            if (! isset($currencies[(int) ($r['currency'] ?? 0)])) {
                $problems[] = __('Choose a currency.');
            }
            if (! in_array($r['side'] ?? '', ['credit', 'debit'], true)) {
                $problems[] = __('Choose credit or debit.');
            }
            if (mb_strlen((string) ($r['description'] ?? '')) > 500) {
                $problems[] = __('The description is too long.');
            }
            if ($problems) {
                $this->rowErrors[$i] = implode(' ', $problems);
            }
            $clean[$i] = $amount;
        }
        if ($this->rowErrors) {
            return;
        }

        // a back-dated entry keeps the chosen day with the time of saving, so the order of the day is kept
        $at = Carbon::parse($this->date);
        $at = $at->isToday() || $at->isFuture() ? now() : $at->setTimeFrom(now());
        $failed = null;
        try {
            // all rows or none: a row the ledger refuses undoes the ones before it
            DB::transaction(function () use ($rows, $clean, $accounts, $currencies, $posting, $at, &$failed) {
                foreach ($rows as $i => $r) {
                    $failed = $i;
                    $posting->entry($accounts[(int) $r['account']], $currencies[(int) $r['currency']], $clean[$i], $r['side'], array_key_exists('cash', $r) ? (bool) $r['cash'] : $this->cash, trim((string) ($r['description'] ?? '')) ?: null, $at->copy());
                }
            });
        } catch (InvalidArgumentException $e) {
            $this->rowErrors[$failed] = $e->getMessage();

            return;
        }

        $n = count($rows);
        $this->rows = [];
        $this->open = false;
        $this->date = now()->toDateString();
        $this->dispatch('toast', message: trans_choice(':count entry saved.|:count entries saved.', $n, ['count' => $n]));
        $this->dispatch('entry-saved', last: null);
    }

    public function render()
    {
        return view('livewire.tenant.entries.multi', ['currencies' => Lookups::currencies()]);
    }
}
