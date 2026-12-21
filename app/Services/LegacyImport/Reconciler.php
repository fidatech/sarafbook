<?php

namespace App\Services\LegacyImport;

use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Database\Connection;

/**
 * Compares the old database (staging) with the new client database, to the exact figure.
 * Old figures are computed in SQL straight from the old tables, the way the old system
 * computed them (CAST of the stored text), independently of how the importer parsed them.
 */
class Reconciler
{
    private const AMT = "CAST(COALESCE(NULLIF(%s,''),'0') AS DECIMAL(20,4))";

    public function __construct(private Connection $old, private Connection $new) {}

    /** @return list<array{name:string, passed:bool, compared:int, mismatches:int, examples:list<mixed>}> */
    public function run(): array
    {
        return [
            $this->accountBalances(),
            $this->cashBalances(),
            $this->statementLines(),
            $this->voided(),
            $this->ledgerBalanced(),
            $this->balanceCache(),
            $this->hawalas(),
            $this->exchanges(),
            $this->users(),
        ];
    }

    private function net(): string
    {
        return sprintf(self::AMT, 'credit').' - '.sprintf(self::AMT, 'debit');
    }

    /** @param array<string,string> $a @param array<string,string> $b */
    private function compare(string $name, array $old, array $new): array
    {
        $keys = array_unique(array_merge(array_keys($old), array_keys($new)));
        $bad = [];
        foreach ($keys as $k) {
            $o = $old[$k] ?? '0';
            $n = $new[$k] ?? '0';
            if (bccomp((string) $o, (string) $n, 4) !== 0) {
                $bad[] = ['key' => $k, 'old' => (string) $o, 'new' => (string) $n];
            }
        }

        return ['name' => $name, 'passed' => ! $bad, 'compared' => count($keys), 'mismatches' => count($bad), 'examples' => array_slice($bad, 0, 20)];
    }

    /** Balance of every account except cash, per currency (old account id : old currency id). */
    private function accountBalances(): array
    {
        $old = $this->old->table('entries')->where('status', 'active')->where('customer_id', '<>', 1)
            ->groupBy('customer_id', 'currency_id')
            ->selectRaw("customer_id a, currency_id c, SUM({$this->net()}) v")->get()
            ->mapWithKeys(fn ($r) => ["{$r->a}:{$r->c}" => (string) $r->v])->all();

        $new = $this->new->table('transaction_lines as l')
            ->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->join('currencies as c', 'c.id', '=', 'l.currency_id')
            ->where('l.status', Transaction::POSTED)->whereNotNull('a.legacy_customer_id')
            ->where(fn ($q) => $q->whereNull('a.system_key')->orWhere('a.system_key', '<>', Account::CASH))
            ->groupBy('a.legacy_customer_id', 'c.legacy_id')
            ->selectRaw('a.legacy_customer_id a, c.legacy_id c, SUM(l.credit) - SUM(l.debit) v')->get()
            ->mapWithKeys(fn ($r) => ["{$r->a}:{$r->c}" => (string) $r->v])->all();

        return $this->compare('Account balances (account, currency)', $old, $new);
    }

    /** Cash per currency: old = active rows with is_safe = 1 on any account; new = cash account. */
    private function cashBalances(): array
    {
        $old = $this->old->table('entries')->where('status', 'active')->whereRaw("is_safe = '1'")
            ->groupBy('currency_id')->selectRaw("currency_id c, SUM({$this->net()}) v")->get()
            ->mapWithKeys(fn ($r) => [(string) $r->c => (string) $r->v])->all();

        $new = $this->new->table('transaction_lines as l')
            ->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->join('currencies as c', 'c.id', '=', 'l.currency_id')
            ->where('l.status', Transaction::POSTED)->where('a.system_key', Account::CASH)
            ->groupBy('c.legacy_id')->selectRaw('c.legacy_id c, SUM(l.debit) - SUM(l.credit) v')->get()
            ->mapWithKeys(fn ($r) => [(string) $r->c => (string) $r->v])->all();

        return $this->compare('Cash per currency', $old, $new);
    }

    /**
     * Every statement line, in statement order, per account (except cash) and currency:
     * same old row, same amount, same running balance.
     */
    private function statementLines(): array
    {
        $old = $this->old->table('entries')->where('status', 'active')->where('customer_id', '<>', 1)
            ->orderBy('customer_id')->orderBy('currency_id')->orderBy('created_at')->orderBy('id')
            ->selectRaw("id, customer_id a, currency_id c, {$this->net()} v")->cursor();

        $new = $this->new->table('transaction_lines as l')
            ->join('transactions as t', 't.id', '=', 'l.transaction_id')
            ->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->join('currencies as c', 'c.id', '=', 'l.currency_id')
            ->where('l.status', Transaction::POSTED)->whereNotNull('a.legacy_customer_id')
            ->where(fn ($q) => $q->whereNull('a.system_key')->orWhere('a.system_key', '<>', Account::CASH))
            ->orderBy('a.legacy_customer_id')->orderBy('c.legacy_id')->orderBy('l.posted_at')->orderBy('l.transaction_id')->orderBy('l.id')
            ->selectRaw('t.legacy_entry_id id, a.legacy_customer_id a, c.legacy_id c, l.credit - l.debit v')->cursor();

        $bad = [];
        $compared = 0;
        $runOld = $runNew = '0';
        $group = null;
        $newIt = $new->getIterator();
        foreach ($old as $o) {
            $n = $newIt->valid() ? $newIt->current() : null;
            $newIt->next();
            $compared++;
            $g = "{$o->a}:{$o->c}";
            if ($g !== $group) {
                $group = $g;
                $runOld = $runNew = '0';
            }
            $runOld = bcadd($runOld, (string) $o->v, 4);
            $runNew = $n ? bcadd($runNew, (string) $n->v, 4) : $runNew;
            if (! $n || (int) $n->id !== (int) $o->id || "{$n->a}:{$n->c}" !== $g || bccomp((string) $n->v, (string) $o->v, 4) !== 0 || bccomp($runOld, $runNew, 4) !== 0) {
                if (count($bad) < 20) {
                    $bad[] = ['old_row' => $o->id, 'new_row' => $n->id ?? null, 'account' => $g, 'old_amount' => (string) $o->v,
                        'new_amount' => isset($n) ? (string) $n->v : null, 'old_running' => $runOld, 'new_running' => $runNew];
                }
                $bad[] = null;
            }
        }
        $extra = 0;
        while ($newIt->valid()) {
            $extra++;
            $newIt->next();
        }
        $count = count(array_filter($bad, fn ($b) => $b === null)) + $extra;

        return ['name' => 'Statement lines and running balances', 'passed' => $count === 0, 'compared' => $compared,
            'mismatches' => $count, 'examples' => array_values(array_filter($bad))];
    }

    private function voided(): array
    {
        $old = $this->old->table('entries')->where('status', '<>', 'active')
            ->selectRaw("COUNT(*) n, SUM({$this->net()}) v")->first();
        $new = $this->new->table('transactions as t')->join('transaction_lines as l', function ($j) {
            $j->on('l.transaction_id', '=', 't.id')->where('l.line_no', 1);
        })->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('t.status', Transaction::VOIDED)->whereNotNull('t.legacy_entry_id')
            ->selectRaw('COUNT(*) n, SUM(CASE WHEN a.system_key = ? THEN l.debit - l.credit ELSE l.credit - l.debit END) v', [Account::CASH])->first();

        return $this->compare('Deleted rows (count, total)', ['count' => (string) $old->n, 'total' => (string) ($old->v ?? 0)],
            ['count' => (string) $new->n, 'total' => (string) ($new->v ?? 0)]);
    }

    private function ledgerBalanced(): array
    {
        $bad = $this->new->table('transaction_lines')->groupBy('transaction_id', 'currency_id')
            ->havingRaw('SUM(debit) <> SUM(credit)')->selectRaw('transaction_id, currency_id, SUM(debit) d, SUM(credit) c')->limit(20)->get();
        $n = $this->new->table('transactions')->count();

        return ['name' => 'Every transaction balances', 'passed' => $bad->isEmpty(), 'compared' => $n,
            'mismatches' => $bad->count(), 'examples' => $bad->map(fn ($r) => (array) $r)->all()];
    }

    private function balanceCache(): array
    {
        $lines = $this->new->table('transaction_lines')->where('status', Transaction::POSTED)->groupBy('account_id', 'currency_id')
            ->selectRaw('account_id a, currency_id c, SUM(credit) - SUM(debit) v')->get()
            ->mapWithKeys(fn ($r) => ["{$r->a}:{$r->c}" => (string) $r->v])->all();
        $cache = $this->new->table('account_balances')->selectRaw('account_id a, currency_id c, credit_total - debit_total v')->get()
            ->mapWithKeys(fn ($r) => ["{$r->a}:{$r->c}" => (string) $r->v])->all();

        return $this->compare('Balance cache matches lines', $lines, $cache);
    }

    private function hawalas(): array
    {
        if (! $this->old->getSchemaBuilder()->hasTable('remittances')) {
            return ['name' => 'Hawalas', 'passed' => true, 'compared' => 0, 'mismatches' => 0, 'examples' => []];
        }
        $old = $this->old->table('remittances')->groupBy('hawala_type', 'first_currency')
            ->selectRaw('LOWER(hawala_type) d, first_currency c, COUNT(*) n, SUM(first_amount) v')->get()
            ->mapWithKeys(fn ($r) => ["{$r->d}:{$r->c}" => $r->n.'|'.bcadd((string) $r->v, '0', 4)])->all();
        $new = $this->new->table('hawalas as h')->join('currencies as c', 'c.id', '=', 'h.currency_id')
            ->groupBy('h.direction', 'c.legacy_id')->selectRaw('h.direction d, c.legacy_id c, COUNT(*) n, SUM(h.amount) v')->get()
            ->mapWithKeys(fn ($r) => ["{$r->d}:{$r->c}" => $r->n.'|'.bcadd((string) $r->v, '0', 4)])->all();

        return $this->compareStrings('Hawalas (count and total per direction, currency)', $old, $new);
    }

    private function exchanges(): array
    {
        if (! $this->old->getSchemaBuilder()->hasTable('exchanges')) {
            return ['name' => 'Exchanges', 'passed' => true, 'compared' => 0, 'mismatches' => 0, 'examples' => []];
        }
        $old = $this->old->table('exchanges')->groupBy('purchase_currency')
            ->selectRaw('purchase_currency c, COUNT(*) n, SUM(purchase_amount) v')->get()
            ->mapWithKeys(fn ($r) => [(string) $r->c => $r->n.'|'.bcadd((string) $r->v, '0', 4)])->all();
        $new = $this->new->table('exchanges as x')->join('currencies as c', 'c.id', '=', 'x.buy_currency_id')
            ->groupBy('c.legacy_id')->selectRaw('c.legacy_id c, COUNT(*) n, SUM(x.buy_amount) v')->get()
            ->mapWithKeys(fn ($r) => [(string) $r->c => $r->n.'|'.bcadd((string) $r->v, '0', 4)])->all();

        return $this->compareStrings('Exchanges (count and total per currency)', $old, $new);
    }

    private function users(): array
    {
        if (! $this->old->getSchemaBuilder()->hasTable('users')) {
            return ['name' => 'Users', 'passed' => true, 'compared' => 0, 'mismatches' => 0, 'examples' => []];
        }
        $old = $this->old->table('users')->pluck('password', 'id')->map(fn ($v) => (string) $v)->all();
        $new = $this->new->table('users')->whereNotNull('legacy_id')->pluck('password', 'legacy_id')->map(fn ($v) => (string) $v)->all();

        return $this->compareStrings('Users (same password hash)', $old, $new);
    }

    private function compareStrings(string $name, array $old, array $new): array
    {
        $keys = array_unique(array_merge(array_keys($old), array_keys($new)));
        $bad = [];
        foreach ($keys as $k) {
            if (($old[$k] ?? null) !== ($new[$k] ?? null)) {
                $bad[] = ['key' => $k, 'old' => $old[$k] ?? null, 'new' => $new[$k] ?? null];
            }
        }

        return ['name' => $name, 'passed' => ! $bad, 'compared' => count($keys), 'mismatches' => count($bad), 'examples' => array_slice($bad, 0, 20)];
    }
}
